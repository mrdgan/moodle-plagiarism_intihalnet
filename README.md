# intihal.net Plagiarism Plugin for Moodle

Moodle plagiarism plugin that automatically submits assignment file uploads to [intihal.net](https://intihal.net) for similarity detection and displays the results inline in the grading interface.

## Features

- Automatically sends uploaded assignment files to intihal.net on submission
- Polls for results via a scheduled task and displays similarity scores in the grading view
- Configurable allowed file types, polling batch size, and maximum retry attempts
- Supports Turkish and English

## Requirements

- Moodle 4.0 or later
- An active intihal.net API key

## Installation

1. Download the plugin zip and extract it into `plagiarism/intihalnet/` inside your Moodle installation.
2. Visit **Site administration → Notifications** to run the installer.
3. Go to **Site administration → Plugins → Plagiarism → intihal.net integration** and enter your API key.

## Configuration

| Setting | Description |
|---|---|
| Enable plugin | Turns submission and result polling on/off |
| API key | Your X-Api-Key from intihal.net |
| Submit endpoint | File upload URL (default: `https://app.intihal.net/api/lms/submit`) |
| Result endpoint base | Base URL for result queries (default: `https://app.intihal.net/api/lms/result/`) |
| Allowed file types | Comma-separated extensions, e.g. `pdf,doc,docx` |
| Polling batch size | Records checked per cron run (default: 100) |
| Maximum polling attempts | Records exceeding this limit are marked failed (default: 50) |

## License

GNU GPL v3 or later — see [COPYING](https://www.gnu.org/licenses/gpl-3.0.html).
