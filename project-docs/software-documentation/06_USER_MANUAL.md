# 06 — End-User Manual

**Project:** Mezmur Zemseretee Hiwot (መሠረተ ሕይወት / Mezmur Zelideta)  
**Last Updated:** 2026-11-26  
**Verified Version:** `1.5.3+38`  
**Audience:** Sunday School members, students, choir members, and teachers.

---

## 1. Account Registration & Sign-In

1. **Register (`RegisterScreen` — `/register`):**
   - Enter your **Full Name**, **Phone Number**, optional **Email**, **Member Group** (`youth_adult`, `married`, etc.), and a **4- or 6-digit PIN**.
   - Optionally complete your membership profile fields.
2. **Sign In (`LoginScreen` — `/login`):**
   - Enter your **Phone Number or Email** and **PIN**.
   - *Security Rule:* 5 consecutive wrong PINs lock the account for 15 minutes. Ordinary member accounts are tied to **one trusted device**; contact an administrator to reset your device if you change phones.
3. **Forgot PIN (`ForgotPasswordScreen` — `/forgot`):**
   - Request a **6-digit reset code** sent to your linked **Telegram** account or **Email**, then set a new PIN.
4. **Forced PIN Change (`/change-password`):** If your account was created by an administrator with a temporary PIN, you will be prompted to set a new PIN before accessing the app.

---

## 2. Super-App Hub & Navigation

On login, you land on the **Hub (`HubScreen` — `/hub`)** (unless your account is restricted to a single module):
- **Promotions & Holy Day Banner:** View featured church banners and today's **Sinksar** feast/fasting summary (tap to open `SinksarScreen` at `/sinksar`).
- **Education Card (`ትምህርት` — `/edu`):** Opens the 5-tab Education workspace (`Home`, `Classes`, `My Library`, `Progress`, `Settings`).
- **Mezmur Card (`መዝሙር` — `/home`):** Opens the 5-tab Mezmur workspace (`Home`, `Categories`, `Library`, `Programs`, `Settings`).
- **Navigation Drawer (`AppNavigationDrawer`):** Access Hub, Education, Mezmur, Admin Panel (for staff/admins), Settings, About, and Light/Dark theme toggle.

---

## 3. Mezmur Browsing, Playback, Lyrics, Favorites & Downloads

1. **Browse & Search (`/home`, `/home/categories`, `/home/search`):**
   - View **Category of the Day**, recent, and popular Mezmurs on `/home`.
   - Browse hierarchical categories (`/home/categories`) or search by Amharic/English title and lyrics (`/home/search`).
2. **Read Lyrics & Play Audio (`/home/mezmur/:id`, `/player`):**
   - Open any hymn (`MezmurScreen`) to read lyrics and adjust text size. Hymns with time-synced `.lrc` data highlight and scroll automatically with the audio.
   - Tap **Play** to stream in the background (`just_audio`). Use the persistent **MiniPlayer** or full-screen **NowPlayingScreen** (`/player`) for queue management, shuffle, repeat, playback speed (`0.5x–2.0x`), and sleep timer.
   - If a YouTube link is available, tap **Watch on YouTube**.
3. **Favorites & Offline Downloads (`/library`):**
   - Tap the **Heart** icon to favorite a Mezmur.
   - Tap **Download** to store lyrics (and audio/cover based on `/settings/downloads`) in your local `offline_mezmurs` vault for offline playback.

---

## 4. Offline Access

- **Available Offline:** Downloaded Mezmurs (lyrics + audio), your **Digital Member ID & QR Card** (`/settings/me`), personal/program **Reminders**, and cached home/category lists.
- **Automatic Synchronization:** Favorites, downloads, reminders, and lesson completions made offline are saved to `sync_queue` and automatically uploaded when connectivity returns (`SyncStatusSheet`).

---

## 5. Programs, Events & Attendance

1. **Programs & Calendar (`/programs`, `/programs/calendar`):**
   - View upcoming programs on the unified Ethiopian/Gregorian calendar (`UnifiedCalendarScreen`).
   - Open `ProgramDetailScreen` (`/programs/:id`) to view location/time, configure personal reminders (`/settings/reminders`), or submit an **Absence Excuse** before the cutoff deadline.
2. **Attendance (`/settings/me`, `/settings/attendance`):**
   - Present your **QR Code** (`/settings/me`) to the program's assigned attendance taker and provide your on-screen **digital signature** when prompted.
   - View your personal attendance calendar and yearly summary at **Settings → My Attendance** (`/settings/attendance`).

---

## 6. Education (`ትምህርት`), Lessons, Assignments, Quizzes & Results

1. **Education Home & Classes (`/edu`, `/edu/classes`, `/edu/register`):**
   - View your assigned grade curriculum, "Continue Learning" recommendation, and open class registration windows.
2. **Lessons & Materials (`/edu/learn`, `/edu/learn/lesson/:id`):**
   - Open assigned subjects → units → lessons and direct grade/course materials (text, PDF, audio); mark lessons complete.
3. **Announcements & Assignments (`/edu/announcements`, `/edu/assignments`):**
   - Read teacher announcements, view assignment instructions/deadlines, upload submission files, and review graded feedback.
4. **Quizzes, Scores & Self-Service (`/edu/quiz/:id`, `/edu/my-scores`, `/edu/services`):**
   - Attempt timed quizzes (within allowed attempt limits), review results once released, track scores across Quizzes/Exams, Learning Progress, and Activity History (`/edu/my-scores`), and submit student requests or complaints (`/edu/services`).

---

## 7. Library, Book Borrowing & Seleda Magazine

- **Digital & Physical Library (`/edu/library`, `/edu/my-books`):**
  - Browse books by category, download digital PDF/EPUB books into the encrypted offline **Book Vault**, listen to audio narrations where provided, or submit borrow requests for physical copies and track active loans in `/edu/my-books`.
- **Seleda Magazine (`/edu/magazines`, `/edu/magazine/:id`):**
  - Read monthly Seleda digital magazine PDFs and complete issue quizzes.

---

## 8. Notifications, Chat, Contributions & Settings

- **Notifications (`/notifications`, `/settings/notifications`):** Read notifications across 8 topics and configure push/email/Telegram delivery preferences.
- **Department Chat (`/settings/chat`):** Join department group chats and private threads.
- **Contributions (`/settings/payments`):** Check Ethiopian-month contribution history and upload bank-transfer receipt images.
- **Profile, Security & Guidance (`/settings`):** Edit profile or request name/phone changes (`/settings/profile`), change PIN (`/settings/password`), manage sessions (`/settings/sessions`), link Telegram, or open the **Guidance Center (`/settings/guidance`)**.
