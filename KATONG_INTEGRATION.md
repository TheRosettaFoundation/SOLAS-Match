# Katong TMS integration

Katong can be used instead of Phrase TMS, chosen per organisation. Projects created for a flagged
organisation go to Katong. All other organisations keep using Phrase, with no change.

## Setup

1. **Database.** On an existing database, run `db/katong_migration.sql`. Then re-create the
   procedures it lists and run the "Katong TMS integration" section near the end of `db/schema.sql`.
   That section adds:
   - the tables `katong_orgs`, `katong_projects`, `katong_webhook_deliveries` and `katong_task_metrics`;
   - their procedures;
   - task type 40, "SME Review".
2. **Default user.** Create a TWB user, for example "Katong MT", to be the (machine) translator.
3. **Config.** Fill in the `[katong]` section of `Common/conf/conf.ini` (see `conf.template.ini`):
   - `api_url`, `base_url`, `api_key` and `partner_id`;
   - `default_user_id`, the id of the user from step 2.
4. **Webhook.** As a site admin, open `/katong_register_webhook`. This registers
   `{site.location}katong_hook` with Katong. Copy the secret it shows into `webhook_secret`.
   The secret is shown only once.
5. **Organisation.** As a site admin, open the organisation page and switch on
   "Use Katong TMS instead of Phrase for new projects".

## How it works

- **Project creation.**
  - Each target language gets its own workflow, chosen on the create form:
    - Translation only;
    - Translation and Revision;
    - Translation, Revision and SME Review.
  - One Katong job is created per project. It covers all target languages, with `review_langs` and
    `sme_langs` set from those choices.
- **Data stored.** Data is stored in the same tables as for Phrase. `MemsourceProjects.tms = 1`
  marks a Katong project.
  - `MemsourceProjects`:
    - `workflow_level_1..3` are always `Translation`, `Revision`, `SME Review`;
    - `memsource_project_uid` is the Katong job id.
  - `MemsourceTasks`:
    - `workflowLevel` is 1 for the Katong `mt` task, 2 for `review` and 3 for `sme_review`;
    - `memsource_task_uid` is the Katong task id;
    - `task` is the Katong target language.
- **Translation tasks.** They are done by machine translation. They are claimed by
  `katong.default_user_id` and completed by the Katong `task.status_changed` webhook.
- **Claims and deadlines.**
  - Claiming a task assigns it in Katong.
  - Unclaiming assigns it to the default user, because Katong cannot unassign.
  - Deadline changes are sent to Katong when the task is (re)assigned.
- **Work URL.** `{katong.base_url}work/{katong_task_id}`. Linguists sign in with SAML.
- **Download.** The output keeps the original file name. If Katong changed the format, the
  extension changes too, for example a PDF comes back as `.docx`.
- **Results.** When a Revision or SME Review task completes:
  - Its payable time and word counts by match band are saved in `katong_task_metrics`.
  - The word counts are also saved in `post_analysis_s`, like a Phrase post analysis.
- **Reopen.** When a job is reopened (`job.reopened`), a new Revision task is created for round 2.
- **Cancel.** A cancelled Katong task cannot be un-cancelled.
- **Sync.** The "Sync" button on the project page re-reads the Katong job. It creates missing
  tasks and brings statuses up to date.

## Translation-step metrics and splitting Revision

- **Metrics for every step.** Task metrics (`GET /v1/tasks/{id}/metrics`) are saved in
  `katong_task_metrics` for the Translation step as well as for Revision and SME Review:
  - for the Translation step, when TWB creates it and again when MT completes;
  - for Revision and SME Review, when they complete.

  Only Revision and SME Review are also written to `post_analysis_s`.
- **Weighted Word Count (WWC).** It is computed for each language from the Translation step's
  `words_by_band`:

  `WWC = 0.15*tm_101 + 0.25*tm_100 + 0.40*fuzzy_95_99 + 0.60*fuzzy_85_94 + 0.75*fuzzy_75_84 + 0.80*mt + 1.00*new`
- **Split.** If WWC > 2000, that language's round-1 Revision task is split in Katong into
  `floor(WWC/2000) + 1` parts, before TWB creates the Revision tasks. Each part becomes its own
  TWB Revision task (`internalId` "n.part", with its segment range). SME Review waits for all
  parts to be complete.
- **Timing.** The WWC is only computed once that language's Translation step is `completed`.
  Before MT has run, unmatched words may count as `new` rather than `mt`, which would overstate the
  WWC. Until then, that language's Revision and SME Review tasks are held back. The Translation
  step's `completed` hook triggers a sync, which computes the WWC, splits if needed and creates the
  tasks. If MT fails or is cancelled, the Revision step is created as one task, without a split.
- **Limits.**
  - Katong cuts parts at segment and paragraph boundaries, so one part's WWC can be above or
    below WWC/n.
  - Katong allows at most 20 parts.
  - Round-2 reviews (after a reopen) are not split.

## Project, human translation and reopening (Katong API update)

- **Create job.** The job is created with:
  - a `project` object: `external_ref` is the same as the job's `external_ref`, `name` is the same as its `title`, and `url` is `{site.location}project/{project_id}/view/`;
  - `sme_mode: "edit"`.

  `quality_check`, `tm_ids`, `termbase_ids` and `reference_file_ids` are not sent.
- **Human translation.** If a language has no usable MT, Katong turns its `mt` task into a `translate` task with the same id. It sends `task.status_changed` with `kind: translate`, `status: queued` and `human_translation: true`. TWB then:
  - removes the default user's claim, so the task is Pending Claim and linguists can claim it or be assigned (Katong role `translator`);
  - sets `mt_used = -1`, which also shows its Work URL;
  - gives it a human-translation deadline;
  - never marks it complete itself.
- **Splitting when the Translation step's hook arrives.** This happens when MT completes, or when MT is not possible. The Translation step's metrics are read and saved, then:
  - A human Translation task is split if
    `WWC = 0.10*tm_101 + 0.20*tm_100 + 0.35*fuzzy_95_99 + 0.60*fuzzy_85_94 + 0.80*fuzzy_75_84 + 0.60*mt + 1.00*new` is over 2000.
    Part 1 keeps the existing TWB task (internal id "L.1", its segment range and words). Parts 2..n become new Translation tasks.
  - The round-1 Revision task is split if the review WWC, from the same Translation-step metrics, is over 2000.
  - In both cases the number of parts is `floor(WWC/2000) + 1`, at most 20.
- **Deadlines with human translation.** The time to the project deadline (less a day for the project manager) is shared:
  - Translation gets 50%, or 40% if the language has SME Review;
  - Revision gets up to 80% if there is SME Review;
  - SME Review gets the rest.
- **Reopen.** On the task page, `SITE_ADMIN`, `PROJECT_OFFICER`, `VOLUNTEER_PO`, `NGO_ADMIN` and `NGO_PROJECT_OFFICER` see a "Reopen" button next to the Work URL. It appears on completed Katong Revision, SME Review and human Translation tasks, when no overlapping later step is In Progress or Complete.
  - After a confirmation, it calls `POST /v1/tasks/{id}/reopen` with `{"reason": "Needs rework"}` and sets the same TWB task back to In Progress. No new task is created.
  - Katong's `task.status_changed` (completed → in_progress) does the same, so a reopen made in Katong is also reflected.
  - When the task completes again, its metrics are read again (`katong_task_metrics` and `post_analysis_s`).
  - If Katong refuses with 409, the error is shown and nothing changes.

## Several files per project (ZIP upload)

- **Who can upload a ZIP.** Organisations using Katong may upload a ZIP as the project file. For Phrase organisations a ZIP is still refused.
- **What a ZIP may contain.**
  - Every file must be one of the types allowed for a single upload: DOCX, XLSX, PPTX, ODT, TXT or CSV. Otherwise the upload is rejected with a message naming the file.
  - Folders, `__MACOSX` and hidden files are skipped.
  - A file's name is its path in the ZIP, with "/" replaced by "_".
  - At most 50 files, each at most 20 MB.
  - An empty ZIP, an empty file, a repeated name and a ZIP inside the ZIP are all refused.
- **One Katong job per file**, all in the same Katong project:
  - `project.external_ref` is `twb-project-{id}`;
  - each job's `external_ref` is `twb-project-{id}-1`, `-2`, …;
  - a single file keeps `twb-project-{id}`.
- **`katong_projects` has one row per job,** with `file_index` and `source_path`. Each file is stored at `files/proj-{id}/katong/{n}/{name}`. `katong_task_jobs` records the job of each TWB task.
- **TWB task numbering.** Each file × language has its own internal id top level: `file_index × number of languages + language + 1`. Splits are numbered `top.part`. Prerequisites, deny lists and the prerequisite rebuild after a split therefore keep each file separate.
- **Hooks, Sync and downloads.**
  - Hooks sync the job they are about.
  - The Sync button syncs every job of the project.
  - A task's download is its own file's deliverable, under that file's name.
- **Existing databases:** run the "Several files" part of `db/katong_migration.sql`.
