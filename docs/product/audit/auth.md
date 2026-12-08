# Audit: authentication and authorization

Part A of T024. What the repository does today for login, sessions, passwords, and "who may
call what", and what is wrong with it. Evidence comes only from reading code (branch
`agent/d1-product-docs`, based on `e3755a9`). No database, `.env` or running app was used.

## How to read this document

- **Authentication** means "who are you" (login, session, password). **Authorization** means
  "what may you do" (role checks, ownership checks).
- Every statement is marked:
  - **today**: what the code does now, with `file:line`.
  - **must**: a requirement for later milestones.
  - **recommended**: a suggestion, with the reason and the cost.
  - **open**: a question for the owner, with a recommended answer.
- Every finding has an ID (`A-1`, `A-2`, ...) and a severity:
  - **critical**: a security hole or data loss.
  - **major**: wrong or fragile behaviour.
  - **minor**: cleanliness.
- A **Livewire action** is a public method on a Livewire component. The browser can call it
  at any time by sending a request to `/livewire/update`. A **snapshot** is the component
  state that Livewire puts in the page HTML; the browser sends it back with each call.

## Summary

The biggest problems, in order of risk:

1. Role and route checks only run when a page is first loaded. Livewire actions run later
   through `/livewire/update`, which re-checks "logged in" but not "is admin" or "is teacher".
   Almost no action checks permission itself (A-20 to A-28, includes P16).
2. Teachers can read, change and delete other teachers' exams, questions and assignments by
   changing an ID in a URL or request (A-14 to A-18).
3. The Livewire exam attempt page has its permission check commented out. Any student can open
   any other student's attempt. The page also sends the answer key to the browser (A-11, A-12).
4. Login has no rate limit. Every account starts with the password `password`, and student
   NIS numbers created by the admin form are `202600` plus a number from 1 to 1000
   (A-1, A-2).
5. There is no password reset of any kind (A-8).

Section "Recommended order of fixes" at the end gives an order.

## 1. Login for each role

**today**
- There are two login forms. `GET /login` for students and teachers (`routes/web.php:37`),
  and `GET /login/admin` for admins (`routes/web.php:38`). Both post a field named
  `username` (`app/Http/Controllers/AuthController.php:31`, `:78`).
- Students log in with their NIS (student number). The code looks up
  `Student::where('nis', ...)` (`AuthController.php:41`).
- Teachers log in with their NIP (teacher number), `Teacher::where('nip', ...)`
  (`AuthController.php:42`). The student is checked first, then the teacher
  (`AuthController.php:50`, `:60`).
- Admins log in with their e-mail address, `User::where('email', ...)`
  (`AuthController.php:88`), and must have an `admin` row (`AuthController.php:97`).
- After a successful login the session ID is regenerated (`AuthController.php:56`, `:64`,
  `:101`). This blocks session fixation.
- The login controller is written by hand. No Laravel starter kit (Breeze, Fortify) is
  installed (`composer.json:13-16` lists framework, Livewire and Excel only).

**Findings**

- **A-1 (critical) No rate limit on login.** `POST /login` and `POST /login/admin`
  (`routes/web.php:40-41`) have no `throttle` middleware. The controller has no
  `RateLimiter` call (`AuthController.php:27-73`, `:75-110`). There is no lockout. An
  attacker can try passwords without limit. A-2 makes this much worse.
- **A-2 (critical) Every account starts with the password `password`, and student numbers
  are guessable.** New accounts get `Hash::make('password')`:
  `app/Livewire/Admin/Student/AddStudent.php:87`, `app/Livewire/Admin/Teacher/AddTeacher.php:40`,
  `app/Livewire/Admin/Teacher/EditTeacher.php:53`,
  `app/Imports/admin/student/StudentsImport.php:56`,
  `app/Imports/admin/teacher/TeachersImport.php:38`. Students added through the admin form
  get NIS `"202600{$rand}"` with `$rand` between 1 and 1000
  (`AddStudent.php:78`, `:99`). Anyone can log in as such a student by trying at most 1000
  NIS values with the password `password`, unless the student has changed it.
- **A-3 (major) The login form rejects passwords longer than 16 characters, but the
  change-password form accepts up to 24.** Login validates `password` with `max:16`
  (`AuthController.php:32`, `:79`). Change password allows `max:24`
  (`app/Http/Controllers/UserController.php:25`). A user who picks a 17 to 24 character
  password can no longer log in.
- **A-4 (major) The user is never forced to change the default password.** The only use of
  `hasDefaultPassword()` (`app/Models/User.php:70-78`) is to skip the "old password" field
  (`UserController.php:27-29`) and to show a notice on the profile page
  (`resources/views/user/profile.blade.php:82`). Nothing redirects the user to change it.
- **A-5 (minor) The error message tells whether a username exists.** An unknown username puts
  the error on `username` (`AuthController.php:44-47`, `:91-95`); a wrong password puts it on
  `password` (`:69-71`, `:106-108`). The password hash is also only checked when the user
  exists, so the response time differs too.
- **A-6 (minor) A teacher row without a user row crashes the login.** `$teacher->user->password`
  (`AuthController.php:60`) fails when `user` is null. The code elsewhere expects teachers
  without users: `EditTeacher.php:50` creates one when it is missing.
- **A-7 (minor) Login pages are open to logged-in users.** The four login routes
  (`routes/web.php:37-41`) have no `guest` middleware, so a logged-in user sees the login form
  again instead of their dashboard.
- **A-34 (major) Duplicate NIS or NIP values make login pick an arbitrary row.**
  `AuthController.php:41-42` use `first()`, so with two students on the same NIS only one of
  them can ever log in, and a NIS equal to a teacher's NIP logs in as the student whenever
  the password matches the student's (for example both accounts still on the default
  `password`); otherwise the teacher check at `:60` runs. The database allows duplicates;
  that is owned by `audit/data.md` D-02.

## 2. Passwords: rules, storage, change and reset

**today**
- Passwords are hashed. `User` casts `password` to `hashed` (`app/Models/User.php:111`) and
  the code calls `Hash::make` before saving (`UserController.php:40`). There is no
  `config/hashing.php`, so the framework default (bcrypt) applies.
- The password is hidden from arrays and JSON (`User.php:97-100`).
- Change password: `PATCH /profile/change-password` (`routes/web.php:48`). Rule
  `required|string|min:6|max:24|confirmed` (`UserController.php:25`). The current password is
  required unless the user still has the default one (`UserController.php:27-29`).

**Findings**

- **A-8 (major) There is no password reset.** No route, controller or view handles a
  forgotten password. The password broker in `config/auth.php:93-99` is never used. Students
  do not have a real e-mail address (the admin form invents `student{$rand}@nic.com`,
  `AddStudent.php:86`), so an e-mail reset would not work for them anyway. No admin action
  sets a new password for someone else: `EditTeacher::save` and `EditStudent::updateStudent`
  do not touch the password (`EditTeacher.php:56-59`; `EditStudent.php:91`).
- **A-9 (minor) Weak password rule.** Minimum 6 characters, no check against common passwords
  (`UserController.php:25`).
- **A-10 (minor) Changing the password does not log out other sessions.**
  `UserController.php:40` only updates the hash. Other devices stay logged in.
- **A-35 (minor) `hasDefaultPassword()` runs a bcrypt check on every profile page view**
  (`User.php:72`; `profile.blade.php:82`, `:92`). Cost is small; it goes away with the A-4
  fix if "has the default password" becomes a stored flag.

**must**
- An admin (or homeroom teacher, see Open questions) must be able to set a new password for a
  student or teacher who forgot theirs.
- Login and change-password must use the same maximum length.

## 3. Session, remember-me and logout

**today**
- Sessions are stored in the database by default (`config/session.php:21`), last 120 minutes
  of inactivity (`config/session.php:35`), are not encrypted (`config/session.php:50`), use
  `http_only` (`:185`) and `same_site=lax` (`:202`). `secure` comes from the environment
  (`:172`); its production value is not in the repo.
- Logout is `POST /logout` (`routes/web.php:39`). It logs out, invalidates the session and
  regenerates the CSRF token (`AuthController.php:112-120`). This is correct.
- Remember-me: the controller accepts a `remember` field (`AuthController.php:33`, `:54`,
  `:62`, `:99`), but neither login form has that field (`resources/views/auth/loginform.blade.php:29-30`
  and `adminloginform.blade.php:35-36` show the forms; there is no `remember` input in
  `resources/views/auth/`). So remember-me is never used in practice.

**open**
- How long is the longest exam? If it can approach 120 minutes, a student who is idle on one
  question can lose the session mid-exam. Recommended answer: keep 120 minutes but make every
  autosave extend the session (it already does, because autosave is a normal request), and
  show "you were logged out, your answers are saved" instead of a bare login page.

## 4. How roles are checked

**today**
- Three middleware aliases are registered: `teacher`, `student`, `admin`
  (`bootstrap/app.php:18-26`). Each calls `isTeacher()`, `isStudent()` or `isAdmin()` on the
  user and aborts with 403 (`app/Http/Middleware/EnsureAdmin.php:18-20`,
  `EnsureStudent.php:18-20`, `EnsureTeacher.php:18-20`).
- `isAdmin()` and friends check the class of `entity()` (`User.php:38-51`). `entity()` asks
  `EntityResolver`, which caches "which role row belongs to this user" for 8 hours under
  `user:{id}:entity` (`app/Services/User/EntityResolver.php:16-18`). The order is student,
  then teacher, then admin (`EntityResolver.php:17`).

**Findings**

- **A-29 (major) A removed role keeps working for up to 8 hours while the user row stays.**
  `EntityResolver::forget()` (`EntityResolver.php:24-27`) is never called anywhere in `app/`.
  The stale cache only matters when a role row goes away and the user row stays: deleting a
  teacher deletes the user row (`app/Livewire/Admin/Teacher/DeleteTeacher.php:20`), so the
  next request already fails the `auth` middleware there. One path today does leave the user
  row: `IndexStudent::deleteStudent` deletes only the `students` row
  (`app/Livewire/Admin/Student/IndexStudent.php:120`; the foreign key cascades from `users`
  to `students`, not back, `database/migrations/2025_07_10_062921_create_students_table.php:20`).
  That student cannot log in again (login looks up `students`, `AuthController.php:41`), but
  an already open session keeps passing `EnsureStudent` with the cached, deleted `Student`
  until the cache expires. No code changes an admin or teacher row while keeping the user
  row, so for those roles the issue is latent.
- **A-30 (major) `entity()` ignores the user it is called on.** `HasEntity::entity()`
  resolves `auth()->user()`, not `$this` (`app/Traits/Models/HasEntity.php:17`). So
  `$someOtherUser->isAdmin()` answers for the logged-in user. Today every call site happens
  to use the logged-in user, but any future check on another user will be wrong. It also
  throws when nobody is logged in (`resolve(User $user)` gets `null`).
- **A-31 (minor) A user with two role rows gets the first one.** `EntityResolver.php:17`
  returns the student row before the teacher and admin rows. Whether two rows can exist is a
  data question (`audit/data.md`).

## 5. Why Livewire actions are not protected by the route middleware

**today**
- A Livewire page is guarded by its route middleware only on the first load. Every later
  click goes to `/livewire/update`. On that request Livewire re-runs only the middleware in
  its "persistent" list: `Authenticate`, `AuthenticateSession`, `Authorize`,
  `SubstituteBindings` and a few others
  (`vendor/livewire/livewire/src/Mechanisms/PersistentMiddleware/PersistentMiddleware.php:16-25`).
- The app does not add its own middleware to that list. There is no `config/livewire.php`
  and no `Livewire::addPersistentMiddleware` call (`app/Providers/AppServiceProvider.php:23-28`
  is the only boot code).
- Result: on `/livewire/update`, "is logged in" is checked again, but "is admin", "is
  teacher" and "is student" are not.
- No component uses `#[Locked]` on any property (search of `app/Livewire` for `Locked`
  finds nothing). Any public property that is a plain number or array can be changed by the
  browser before an action runs. Model-typed properties are protected by Livewire itself.
- Only one Livewire action calls a policy: `EditExam::updateExam`
  (`app/Livewire/Exam/EditExam.php:39`).

So each action is only as safe as (a) who can get its snapshot and (b) the IDs it trusts.
Snapshots are signed with the app key but are not tied to a user or a session.

## 6. Route table

Guard column: what actually stops a wrong caller. "auth" = `Route::middleware('auth')`
(`routes/web.php:43`). Role middleware: `student` (`:52`), `teacher` (`:77`), `admin` (`:93`).
"Ownership" = a check that the record belongs to the caller.

| Method and path | Handler | Guard | Ownership check | Finding |
|---|---|---|---|---|
| GET `/` (`web.php:31`) | redirect to login | none | n/a | |
| GET `/up` (`bootstrap/app.php:15`) | framework health check | none | n/a | |
| GET `/login` (`web.php:37`) | `AuthController@loginForm` | none | n/a | A-7 |
| GET `/login/admin` (`web.php:38`) | `AuthController@adminLoginForm` | none | n/a | A-7 |
| POST `/logout` (`web.php:39`) | `AuthController@logout` | CSRF | n/a | |
| POST `/login` (`web.php:40`) | `AuthController@login` | CSRF only, no throttle | n/a | A-1, A-3, A-5 |
| POST `/login/admin` (`web.php:41`) | `AuthController@adminLogin` | CSRF only, no throttle | n/a | A-1, A-5 |
| GET `/profile` (`web.php:47`) | `UserController@profile` | auth | own user | |
| PATCH `/profile/change-password` (`web.php:48`) | `UserController@changePassword` | auth | own user | A-3, A-9, A-10 |
| GET `/student/dashboard` (`web.php:53`) | Livewire `Student\Dashboard\Main` | auth, student | uses own student | |
| GET `/student/exams` (`web.php:56`) | `StudentExamController@index` | auth, student | uses own student | |
| POST `/student/exams/{assignment}/attempt` (`web.php:57`) | `StudentExamController@startAttempt` | auth, student | class check (`StudentExamController.php:79-81`) | A-13 |
| GET `/student/exams/attempt/{examTakerId}` (`web.php:58`) | Livewire `Student\ExamAttempt` | auth, student | **none** (commented out) | A-11, A-12 |
| GET `/student/exams/assignment/{assignment}/result` (`web.php:59`) | `StudentExamController@result` | auth, student | own exam taker (`StudentExamController.php:51-54`) | open Q-3 |
| GET `/student/exams/exam-attempt/{examTakerId}` (`web.php:60`) | `student\exam\ExamAttemptController@examAttempt` | auth, student | yes (`ExamAttemptController.php:26`, `:140-145`) | |
| POST `/student/exams/exam-attempt/autosave` (`web.php:61`) | `ExamAttemptController@autoSave` | auth, student | yes (`:88`) | A-13 |
| POST `/student/exams/exam-attempt/submit` (`web.php:62`) | `ExamAttemptController@submitExam` | auth, student | yes (`:122`) | A-13 |
| GET `/student/grades` (`web.php:66`) | Livewire `Student\Grade\Index` | auth, student | uses own student | |
| GET `/student/classrooms` (`web.php:70`) | Livewire `Student\Classroom\Index` | auth, student | uses own student | |
| GET `/teacher/dashboard` (`web.php:78`) | `DashboardController@teacherDashboard` | auth, teacher | uses own teacher | |
| GET `/teacher/exams/create` (`web.php:79`) | `ExamController@create` | auth, teacher | uses own teacher (`ExamController.php:74`) | |
| POST `/teacher/exams` (`web.php:79`) | `ExamController@store` (empty) | auth, teacher | n/a | |
| GET `/teacher/exams/{exam}` (`web.php:79`) | `ExamController@show` | auth, teacher | **none** | A-14 |
| GET `/teacher/exams/{exam}/edit` (`web.php:79`) | `ExamController@edit` | auth, teacher | **none** | A-14 |
| PUT/PATCH `/teacher/exams/{exam}` (`web.php:79`) | `ExamController@update` (empty) | auth, teacher | n/a | |
| DELETE `/teacher/exams/{exam}` (`web.php:79`) | `ExamController@destroy` | auth, teacher | **none** | A-14 |
| GET `/teacher/exams/{exam}/assignments` (`web.php:80`) | `ExamAssignmentController@index` | auth, teacher | **none** | A-15 |
| GET `/teacher/exams` (`web.php:82`) | `ExamController@indexTeacher` | auth, teacher | uses own teacher | |
| GET `/teacher/exams/{exam}/grades` (`web.php:83`) | `TeacherGradeController@index` | auth, teacher | **none** | A-16 |
| GET `/teacher/exams/{exam}/assignment/{assignment}/correction` (`web.php:84`) | `TeacherGradeController@correction` | auth, teacher | **none**, and `{assignment}` is not tied to `{exam}` | A-16 |
| POST `/teacher/exams/autosave` (`web.php:85`) | `QuestionEditorController@autoSave` | auth, teacher | **none**, trusts `exam_id` and `teacher_id` from the request | A-17 |
| GET `/teacher/classrooms` (`web.php:89`) | `TeacherClassroomController@index` | auth, teacher | uses own teacher (`TeacherClassroomController.php:17`) | |
| GET `/admin/dashboard` (`web.php:95`) | Livewire `Admin\Dashboard\Main` | auth, admin | n/a | |
| GET `/admin/classrooms` (`web.php:96`) | Livewire `Admin\Classroom\Index` | auth, admin (first load only) | n/a | A-20 to A-23 |
| `/admin/teachers` resource, 7 routes (`web.php:97`) | `Admin\TeacherController` (only `index` exists, `TeacherController.php:9`) | auth, admin | n/a | A-24 |
| `/admin/students` resource, 7 routes (`web.php:98`) | `Admin\StudentController` (stub methods) | auth, admin | n/a | A-25 |
| `/admin/courses` resource, 7 routes (`web.php:99`) | `Admin\CourseController` (stub methods) | auth, admin | n/a | |
| `/admin/teachings` resource, 7 routes (`web.php:100`) | `Admin\TeachingController` (stub methods) | auth, admin | n/a | |
| GET `/admin/download/classroom/{classroomId}/students` (`web.php:103`) | `AdminImportExportController@exportClassroomStudents` | auth, admin | n/a | |
| GET `/admin/download/teachers` (`web.php:104`) | `AdminImportExportController@exportTeachers` | auth, admin | n/a | |
| POST `/livewire/update` (Livewire) | every Livewire action below | web group + persistent `auth` only | per action, see section 7 | A-19 |
| POST `/livewire/upload-file` (Livewire) | temporary uploads | signed URL, default rules | n/a | section 9 |
| GET `/livewire/preview-file/{filename}` (`vendor/livewire/livewire/src/Features/SupportFileUploads/SupportFileUploads.php:36`) | preview of a temporary upload | web group, signed URL (`FilePreviewController.php:20`) | n/a | |
| GET `/livewire/livewire.js` (debug) or `/livewire/livewire.min.js` (`vendor/livewire/livewire/src/Mechanisms/FrontendAssets/FrontendAssets.php:23-26`) | Livewire script | none (public asset) | n/a | |
| GET `/livewire/livewire.min.js.map` (`FrontendAssets.php:29`) | source map | none (public asset) | n/a | |
| GET `/storage/{path}` (`config/filesystems.php:36`, `local` disk with `serve => true`) | framework `ServeFile` (`vendor/laravel/framework/src/Illuminate/Filesystem/FilesystemServiceProvider.php:110-116`) | no `web` group; signed URL required in every environment (`ServeFile.php:27-30`, `:55-61`), only the error code differs (404 in production, 403 elsewhere) | n/a | |
| PUT `/storage/{path}` (same disk, `FilesystemServiceProvider.php:118-124`) | framework `ReceiveFile` | signed URL with `upload=1` (`ReceiveFile.php:28-31`, `:45-48`) | n/a | |

Left out on purpose: the dev-only `_debugbar/*` routes and the Laravel Boost routes. Both packages are dev
dependencies (`composer.json:19-23`, `require-dev`) and are not part of a production install.

`routes/api.php` is empty (1 line) and `routes/console.php` only defines `inspire`.
`app/Http/Controllers/api/student/exam/ExamAttemptController.php` exists but no route uses it.

## 7. Livewire action table

"Reachable" means some view embeds the component today. A component that no view embeds can
still be dangerous later, so its gaps are listed as latent.

| Component (file) | Actions callable from the browser | Guard on the action | Reachable from | Finding |
|---|---|---|---|---|
| `Admin\Classroom\Index` | `onClassroomSelected`, `showToast`, `showModal` (`Index.php:17-27`) | none; UI state only | `/admin/classrooms` | |
| `Admin\Classroom\IndexLeftPanel` | `createClassroom` (`:39`); listeners `classroomEdited` (`:93`), `classroomDeleted` (`:130`), `homeroomTeacherEdited` (`:151`), `homeroomTeacherDeleted` (`:170`) | **none** on `createClassroom`; listeners touch UI state only | `/admin/classrooms` | A-20 (P16) |
| `Admin\Classroom\IndexRightPanel` | `selectClassroom(int)` (`:31`), `selectTab` (`:42`), listeners (`:127`, `:154`, `:180`, `:202`, `:223`) | none; reads any classroom by ID | `/admin/classrooms` | A-20 |
| `Admin\Classroom\Form\EditClassroom` | `save` (`:49`) | **none**; `classroomId` not locked (`:13`) | overview tab | A-21 (P16) |
| `Admin\Classroom\Form\EditHomeroomTeacher` | `save` (`:37`), `deleteHomeroomTeacher` (`:53`) | **none**; `classroomId` not locked (`:12`) | overview tab | A-22 (P16) |
| `Admin\Classroom\Form\DeleteClassroom` | `delete` (`:37`), `cancel` (`:70`) | typed confirmation only; **no role check**; `classroomId` not locked (`:10`) | overview tab | A-23 (P16) |
| `Admin\Classroom\AddClassroom` | `addClassroom` (`:47`) | none | only `resources/views/admin/Classroom/Index.blade.php:37`, which no route renders | latent |
| `Admin\Classroom\EditClassroom` | `editClassroom` (`:45`) | none | only `admin/Classroom/Index.blade.php:94`, no route | latent |
| `Admin\Dashboard\Main` | none (mount, placeholder) | n/a | `/admin/dashboard` | |
| `Admin\Teacher\IndexTeacher` | open/close modal methods (`IndexTeacher.php:17-61`) | none; UI state | `/admin/teachers` | |
| `Admin\Teacher\AddTeacher` | `save` (`:30`) | **none** | `/admin/teachers` | A-24 |
| `Admin\Teacher\EditTeacher` | `save` (`:43`) | **none**; `teacherId` not locked (`:14`) | `/admin/teachers` | A-24 |
| `Admin\Teacher\DeleteTeacher` | `delete` (`:13`) | **none**; `teacherId` not locked (`:11`) | `/admin/teachers` | A-24 |
| `Admin\Teacher\Upload` | `import` (`:26`) | file rules only; **no role check** | `/admin/teachers` | A-24 |
| `Admin\Teacher\IndexTeacherDataTable` | none (listener refresh) | n/a | `/admin/teachers` | |
| `Admin\Student\IndexStudent` | `changeCurrentClassroom` (`:36`), modal methods (`:59-106`), `openDeleteModal($studentId)` (`:68`), `deleteStudent` (`:116`) | **none**; `openDeleteModal` loads any student by ID | `/admin/students` | A-25 |
| `Admin\Student\AddStudent` | `resetForm` (`:63`), `addStudent` (`:73`) | **none**; `classroomId` not locked (`:15`) | `/admin/students` | A-25, A-2 |
| `Admin\Student\EditStudent` | `resetForm` (`:81`), `updateStudent` (`:91`) | **none**; `studentId` not locked (`:15`) | `/admin/students` | A-25 |
| `Admin\Student\Upload` | `import` (`:26`) | file rules only; **no role check** | `/admin/students` | A-25 |
| `Admin\Student\IndexStudentDataTable` | `updateCurrentStudents` (`:22`) | none; `currentClassroomId` not locked (`:12`) | `/admin/students` | A-25 |
| `Exam\AddExam` | `addExam` (`:45`) | uses own teacher (`:50`) | `/teacher/exams`, `/teacher/exams/create` | |
| `Exam\EditExam` | `updateExam` (`:35`), `unlockExam` (`:48`), `deleteExam` (`:52`), `resetData` (`:58`), `lockExam` (`:63`), `hydrateFromExam` (`:69`) | `updateExam` has policy (`:39`); **`deleteExam` has none** | `/teacher/exams/{exam}/edit` | A-14, A-18 |
| `ExamAssignment\AssignClasses` | `toggleAssignedTeaching` (`:40`), `assignExam` (`:51`), `refreshAssignment` (`:76`) | **none**; teaching IDs from the browser are trusted | `/teacher/exams/{exam}/assignments` | A-15 |
| `DataTable` (exam assignments) | `delete(ExamAssignment)` (`:27`), `publishExam(ExamAssignment)` (`:40`), `changeStatus(int, $status)` (`:63`) | **none**; any assignment ID | `/teacher/exams/{exam}/assignments` | A-26 |
| `Grade\Teacher\TeacherGradeIndex` | `correction` (`:20`), `changeCurrentAssignment` (`:27`) | none; limited to the exam loaded at mount | `/teacher/exams/{exam}/grades` | A-16 |
| `Grade\Teacher\Correction` | `changePerPage` (`:55`), `previousExamTaker` (`:73`), `nextExamTaker` (`:90`), hook `updatedCurrentExamTakerId` (`:64`) | none; limited to the list loaded at mount | correction page | A-16 |
| `Grade\Teacher\DataTable` | none | n/a | grades page | |
| `Grade\GradeIndex` | `changeCurrentAssignment` (`:18`) | none; contains `dd()` (`:20`) | no view embeds it | latent, minor |
| `Classroom\Teacher\ClassroomIndex` | `changeCurrentTeaching(int)` (`:27`) | limited to own teachings loaded at mount (`:22-24`) | `/teacher/classrooms` | |
| `Classroom\Teacher\ClassroomDataTable` | none (`render()` only, `ClassroomDataTable.php:9-12`) | none | no view embeds it | |
| `Question\AddQuestion` | `addQuestion` (`:61`), `deleteQuestion` (`:168`), `toggleMinimize` (`:225`), `toggleCorrectAnswer` (`:235`), `testContent` (`:244`), `refreshQuestions` (`:205`), hooks `updatedQuestions` (`:97`), `updatedOptions` (`:188`) | **none**; any question ID; any column | no view embeds it | A-27 (latent) |
| `Student\ExamAttempt` | `toggleCorrectAnswer` (`:49`), `toggleMarkedAnswer` (`:58`), `saveCurrentAnswer` (`:65`), `changeIndex` (`:105`), `submit` (`:179`) | **none**; mount check commented out (`:128-134`); `examTakerId` not locked (`:22`) | `/student/exams/attempt/{examTakerId}` | A-11, A-12 |
| `Student\ExamAttemptComponent\Timer` | `examFinished` (`:22`) | none; only dispatches an event | inside `ExamAttempt` | |
| `Student\ExamAttemptComponent\QuestionCard` | `saveCurrentAnswer(int)` (`:31`), hook `updatedCurrentAnswer` (`:25`) | **none**; `examTakerId` not locked (`:15`) | no view embeds it | A-28 (latent) |
| `Student\ExamAttemptComponent\Navigation` | `changeCurrentIndex` (`:16`), `navigate` (`:20`) | none; UI state | no view embeds it | |
| `Student\ExamAttemptComponent\QuestionAnswer` | none | n/a | no view embeds it | |
| `Student\ExamAttemptComponent\QuestionList` | none (`render()` only, `QuestionList.php:9-12`) | none | no view embeds it | |
| `Student\Dashboard\*` (`Main`, `ActiveExams`, `AverageScores`, `ExamStatusCards`, `LatestScores`) | none (mount, placeholder) | n/a | `/student/dashboard` | |
| `Student\Grade\Index` | `search` (`:30`), `sortBy` (`:47`), `toggleOrder` (`:90`) | own student from mount (`:102`) | `/student/grades` | |
| `Student\Classroom\Index` | none | own class from mount (`:28`) | `/student/classrooms` | |
| `StudentsTable` | none | n/a | no view embeds it | |

Where each component is embedded was found by searching `resources/views` for
`<livewire:` and `@livewire(`. Examples: `resources/views/livewire/admin/classroom/tabs/overview.blade.php:45`, `:90`, `:138`;
`resources/views/livewire/admin/teacher/index-teacher.blade.php:73-92`;
`resources/views/livewire/admin/student/index-student.blade.php:152-201`;
`resources/views/livewire/exam-assignment/assign-classes.blade.php:90`.

## 8. Authorization findings

### Student exam attempt

- **A-11 (critical) Any student can open and change any other student's exam attempt.**
  The route `/student/exams/attempt/{examTakerId}` (`routes/web.php:58`) loads
  `ExamTaker::findOrFail($examTakerId)` (`app/Livewire/Student/ExamAttempt.php:124`). The
  permission check is commented out (`ExamAttempt.php:128-134`). The actions then write
  answers with `exam_taker_id => $this->examTakerId` (`:71-80`) and `submit()` marks the
  attempt finished (`:185-187`). `examTakerId` is a plain public `int` (`:22`) that the
  browser can change before any action. The newer controller path
  (`app/Http/Controllers/student/exam/ExamAttemptController.php:26`, `:140-145`) does check
  ownership; the old Livewire route was never removed. The student pages link to the newer
  path (`StudentExamController.php:103`), but the old one still answers.
- **A-12 (critical) The Livewire attempt page sends the answer key to the browser.**
  `ExamAttempt::mount` stores `$exam->toArray()` with all questions in a public property
  (`ExamAttempt.php:141`, `:153`). Questions include `ref_answer` and `ref_answer_embed`
  (`database/migrations/2025_07_10_063244_create_questions_table.php:26-27`); `ref_answer`
  holds the correct option for multiple choice (`app/Livewire/Question/AddQuestion.php:237-239`).
  `Question` has no `$hidden` list (`app/Models/Question.php:16` is the only attribute list).
  Public properties are written into the page HTML, so a student can read the answers. The
  newer controller path selects only safe columns (`ExamAttemptController.php:35`, `:38`).
- **A-13 (critical) The exam time window and status are not enforced.** Severity follows
  `audit/backend.md` B-16, which owns this topic.
  - `startAttempt` only refuses `finished` and `on_hold` (`StudentExamController.php:83-85`),
    so a `not_started` assignment can be started. It does not check `published`, `start_at`
    or `end_at` (`StudentExamController.php:74-107`).
  - `autoSave` does not check whether the attempt is finished or the time is up
    (`ExamAttemptController.php:74-110`; the only status check in the file is in
    `examAttempt`, `:22`). Answers can be changed after submitting.
  - `submitExam` writes whatever `status` the browser sends (`ExamAttemptController.php:117`,
    `:126`). A student can set the status to something other than `finished`, which
    re-opens the attempt in `examAttempt` (`:22`).
  - `startAttempt` calls `dd('gagal')` on error (`StudentExamController.php:106`), which shows
    a debug page instead of the error message on the next line.

### Teacher pages

- **A-14 (critical) Any teacher can view, edit and delete any teacher's exam.** The
  resource-wide policy check is commented out (`app/Http/Controllers/ExamController.php:18-21`).
  `show` (`:94-97`), `edit` (`:102-107`) and `destroy` (`:120-125`) use the bound `Exam` with
  no ownership check. `DELETE /teacher/exams/{id}` deletes another teacher's exam. A policy
  that would do the check exists (`app/Policies/ExamPolicy.php:50-65`).
- **A-15 (critical) Any teacher can assign any teacher's exam, to any class.**
  `ExamAssignmentController@index` loads any exam by ID (`ExamAssignmentController.php:14-19`)
  and renders `AssignClasses`. `assignExam` creates one assignment per ID in
  `assignedTeaching` (`app/Livewire/ExamAssignment/AssignClasses.php:51-62`). That array is
  public and filled by `toggleAssignedTeaching($teaching)` with any value
  (`AssignClasses.php:40-47`); the list shown at mount (`:85-92`) is not used to check it.
- **A-16 (critical) Any teacher can read any class's answers and grades, and start AI
  scoring for them.** `TeacherGradeController@index` and `@correction`
  (`TeacherGradeController.php:13-16`, `:18-30`) have no ownership check, and the
  correction route does not tie `{assignment}` to `{exam}` (`routes/web.php:84` has no
  `scoped()`). `TeacherGradeIndex::correction` then runs `CorrectionService` on the loaded
  assignment (`app/Livewire/Grade/Teacher/TeacherGradeIndex.php:20-24`), which calls the
  OpenAI service (see `audit/backend.md`) and costs money.
- **A-17 (critical) The question editor autosave trusts the exam and teacher from the
  request.** `QuestionEditorController@autoSave` takes `exam_id` and `teacher_id` from the
  request body (`app/Http/Controllers/teacher/exam/QuestionEditorController.php:16-17`), uses
  them to create questions (`:50-52`) and to find questions to update (`:81-83`), and deletes
  any question ID in `deleted_questions` with no filter at all (`:114`). A teacher can add,
  change or delete questions in any exam.
- **A-18 (major) `EditExam::deleteExam` skips the policy that `updateExam` uses.**
  `updateExam` calls `$this->authorize('update', ...)` (`app/Livewire/Exam/EditExam.php:39`);
  `deleteExam` does not (`EditExam.php:52-56`). Combined with A-14 any teacher who can open the
  edit page can delete the exam from it.
- **A-26 (critical) The exam assignment table lets a teacher delete, publish or change the
  status of any assignment.** `DataTable::delete(ExamAssignment $assignment)`,
  `publishExam(ExamAssignment $assignment)` and `changeStatus(int $assignmentId, $status)`
  (`app/Livewire/DataTable.php:27-38`, `:40-61`, `:63-74`) resolve any ID the browser sends,
  with no ownership check. A teacher who opens their own assignments page gets a valid
  snapshot and can then send another teacher's assignment ID. `changeStatus` also stores any
  string as the status (`DataTable.php:65`), with no validation.

### Admin pages (P16 and its extension)

These need a snapshot of the admin page, which only an admin gets on first load. The risk is
that the snapshot keeps working: it is not tied to a user or session, the role is cached for
8 hours (A-29), and the actions never ask "is the caller an admin?". The security review
behind P16 (`docs/TASKS.md:80`) rated the classroom part a security finding; this audit keeps
that rating and extends it to the student and teacher components, as P16 asks.

- **A-19 (critical) The `admin`, `teacher` and `student` middleware do not run on Livewire
  actions.** See section 5 (`PersistentMiddleware.php:16-25`, `AppServiceProvider.php:23-28`,
  `bootstrap/app.php:18-26`). This is the root cause of A-20 to A-28.
- **A-20 (critical) `IndexLeftPanel::createClassroom` has no admin check**
  (`app/Livewire/Admin/Classroom/IndexLeftPanel.php:39-60`). `IndexRightPanel::selectClassroom`
  reads any classroom's overview, students, schedules and teachings by ID
  (`IndexRightPanel.php:31-40`, `:60-96`).
- **A-21 (critical) `Form\EditClassroom::save` has no admin check, and `classroomId` is
  not locked** (`app/Livewire/Admin/Classroom/Form/EditClassroom.php:13`, `:49-58`). The
  browser can change the ID and edit another classroom.
- **A-22 (critical) `Form\EditHomeroomTeacher::save` and `deleteHomeroomTeacher` have no
  admin check, and `classroomId` is not locked**
  (`app/Livewire/Admin/Classroom/Form/EditHomeroomTeacher.php:12`, `:37-51`, `:53-61`).
- **A-23 (critical) `Form\DeleteClassroom::delete` has no admin check, and `classroomId` is
  not locked** (`app/Livewire/Admin/Classroom/Form/DeleteClassroom.php:10`, `:37-50`). The
  typed confirmation phrase (`:42-45`) protects against mistakes, not against a caller.
- **A-24 (critical) Admin teacher components have no admin check.** `AddTeacher::save`
  (`app/Livewire/Admin/Teacher/AddTeacher.php:30`), `EditTeacher::save` with an unlocked
  `teacherId` (`EditTeacher.php:14`, `:43-69`), `DeleteTeacher::delete` with an unlocked
  `teacherId`, which deletes the user account (`DeleteTeacher.php:11`, `:13-24`, user delete at `:20`), and
  `Upload::import` (`app/Livewire/Admin/Teacher/Upload.php:26-32`). Also, resource routes
  `/admin/teachers/create`, `store`, `show`, `edit`, `update`, `destroy`
  (`routes/web.php:97`) point at methods that do not exist (`Admin/TeacherController.php:9`
  is the only method), so they fail with a server error.
- **A-25 (critical) Admin student components have no admin check.**
  `IndexStudent::openDeleteModal` loads any student (`app/Livewire/Admin/Student/IndexStudent.php:68-74`)
  and `deleteStudent` deletes it (`:116-122`); `AddStudent::addStudent` (`AddStudent.php:73-100`);
  `EditStudent::updateStudent` with an unlocked `studentId` (`EditStudent.php:15`, `:91-99`);
  `Upload::import` (`app/Livewire/Admin/Student/Upload.php:26-35`);
  `IndexStudentDataTable::updateCurrentStudents` with an unlocked `currentClassroomId`
  (`IndexStudentDataTable.php:12`, `:22-30`).

### Latent (code no page uses today)

- **A-27 (major) `Question\AddQuestion` would let the browser write any column of any
  question.** `updatedQuestions` splits the property path into `[$index, $field]`
  (`app/Livewire/Question/AddQuestion.php:101`) and runs
  `Question::where('id', $questionId)->update([$field => $value])` (`:134-136`) with no list
  of allowed fields; `$questionId` comes from the public `questions` array (`:18`, `:109`).
  `deleteQuestion` (`:168-182`) and `toggleCorrectAnswer` (`:235-241`) take any question ID.
  `testContent` calls `dd()` (`:244-246`). No view embeds this component, so it is not
  reachable today; it must not be re-used as is.
- **A-28 (minor) `ExamAttemptComponent\QuestionCard::saveCurrentAnswer` writes answers for an
  unlocked `examTakerId`** (`QuestionCard.php:15`, `:31-47`). Not embedded anywhere today.
- **A-32 (minor) Policies and gates that nothing uses.** `ExamTakerPolicy` (`owner`,
  `finished`; `app/Policies/ExamTakerPolicy.php:11-19`) and the `start-attempt` gate
  (`AppServiceProvider.php:25-27`) are never called. `QuestionPolicy` has a `protected`
  constructor (`app/Policies/QuestionPolicy.php:15`), so Laravel could not build it if it were
  used; every method returns `false` except `viewAny`, which returns `true` for a teacher
  (`QuestionPolicy.php:27-29`). `app/Policies/EditExam.php` is a stray file.

## 9. Mass assignment, file uploads, CSRF

**Mass assignment** (a request filling model columns it should not).

- **today** Every model lists `$fillable`, except `Schedule`, which sets `$guarded = []`
  (`app/Models/Schedule.php:9`). `User` allows only `name`, `email`, `password`
  (`User.php:86-90`).
- The real risk is not `$fillable` but code that passes browser input into it: A-17
  (`exam_id`, `teacher_id` from the request into `Question::create`, `Question.php:16`
  allows both), A-26 (`status` string straight into `ExamAssignment`), A-27 (column name from
  the browser into a query-builder `update`, which skips `$fillable` entirely).
- **A-33 (minor) `Schedule` accepts every column** (`Schedule.php:9`). No code path writes
  browser input into it today.

**File uploads**

- **today** Only two uploads exist, the admin Excel imports for students and teachers.
  Both use Livewire `WithFileUploads`, accept only Excel MIME types, and limit size to 10 MB
  (`app/Livewire/Admin/Student/Upload.php:16-23`; `app/Livewire/Admin/Teacher/Upload.php:17-21`).
  The import runs in a database transaction (`Student/Upload.php:33-34`).
- The temporary upload endpoint uses Livewire defaults (no `config/livewire.php`): signed
  URLs and the default 12 MB rule.
- The finding here is the missing admin check on `import()` (A-24, A-25). Imported users get
  the default password (A-2).

**CSRF** (a forged form post from another site).

- **today** No route is excluded from CSRF checks. `bootstrap/app.php:17-27` only registers
  aliases and does not call `validateCsrfTokens(except: ...)`. Both login forms include
  `@csrf` (`loginform.blade.php:30`, `adminloginform.blade.php:36`). Livewire checks the token
  on `/livewire/update` itself. Session cookies use `same_site=lax` (`config/session.php:202`).
  Nothing to fix here.

## 10. Tests

- **today** No test covers login, logout, password change, role middleware or any ownership
  check. `tests/Feature` holds `ExampleTest.php` and seven `Ui*Test.php` files from m2;
  `tests/Unit` holds `ExampleTest.php`.
- **must** Before the auth and authorization work starts, tests must cover: each role can log
  in and reaches its dashboard; each role gets 403 on the other roles' routes; a teacher gets
  403 on another teacher's exam (A-14 to A-17); a student gets 403 on another student's
  attempt (A-11); each admin Livewire action fails for a non-admin caller (A-19 to A-25); login
  is throttled (A-1).

## 11. Open questions for the owner

- **Q-1** Who resets a forgotten student password? Recommended answer: the admin and the
  homeroom teacher can set a new one-time password; the student must change it at next login.
  Students have no e-mail (A-8).
- **Q-2** Should the default password stay `password`? Recommended answer: no. Generate a
  random first password per user, print it on the class list, and force a change at first
  login (A-2, A-4).
- **Q-3** May a student see their result before the teacher publishes it?
  `StudentExamController@result` (`StudentExamController.php:42-71`) does not check
  `published` or the assignment status, and passes all exam questions to the view. Recommended
  answer: show results only after the teacher publishes, and never send `ref_answer` before the
  assignment is finished. Not checked here whether the view prints `ref_answer`; T025 or the
  frontend audit should look.
- **Q-4** Should the old Livewire exam attempt route (`routes/web.php:58`) be removed now,
  before m3? Recommended answer: yes; the controller path replaces it and m3 rebuilds the
  page anyway (A-11, A-12).
- **Q-5** Is the 120-minute idle session long enough for the longest exam? See section 3.

## 12. Recommended order of fixes

Each step is **recommended**; the cost is a rough guess for planning, not a measurement.

1. Remove or lock down the old Livewire attempt route (A-11, A-12). Small: delete one route
   or restore the check. Closes the worst student-side hole.
2. Ownership checks on teacher routes and actions (A-14 to A-18, A-26). Medium: register and
   use `ExamPolicy` in `ExamController`, `ExamAssignmentController`, `TeacherGradeController`,
   `QuestionEditorController`, `DataTable` and `EditExam`, plus tests.
3. P16 extended (A-19 to A-25): make `admin`, `teacher` and `student` persistent Livewire
   middleware, add an explicit check in each admin action, mark ID properties `#[Locked]`.
   Medium. Making the middleware persistent alone fixes most of it cheaply; the per-action
   check is the safety net.
4. Login hardening (A-1, A-2, A-3, A-4, A-5, A-34): throttle, same length rule, forced first
   change, random first passwords. Medium. ARD decision 1 (hand-written controller or Fortify)
   should come first.
5. Role cache (A-29, A-30): call `forget()` when a role row changes, resolve `$this`, shorter
   cache. Small.
6. Password reset by admin or homeroom teacher (A-8). Medium, depends on Q-1.
7. Exam window checks (A-13). Small to medium; fits the m3 student pages work.
8. Clean-up: A-6, A-7, A-9, A-10, A-27, A-28, A-31, A-32, A-33, A-35. Small each.
