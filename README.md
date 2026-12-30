# Exam registration app

A responsive registration interface that validates submissions and appends every
registration to a Google Sheet.

## Connect Google Sheets

1. Open Google Sheets and create a blank spreadsheet.
2. Open **Extensions > Apps Script**.
3. Copy `google-sheets-apps-script.gs` into the Apps Script editor.
4. Replace `SPREADSHEET_ID` with the spreadsheet ID from its URL.
5. Deploy **New deployment > Web app**:
   - Execute as: `Me`
   - Who has access: `Anyone`
6. Copy the web app URL.
7. Set `GOOGLE_SHEETS_WEBHOOK_URL` in `.env` or in the Render environment.

The Apps Script creates these sheet headers automatically:
`Reference`, `Submitted At`, `Full Name`, `Email`, `Phone`, `Date of Birth`,
`Gender`, `Exam / Course`, `Qualification`, and `Address`.

## Run with Docker

```powershell
docker build -t exam-registration .
docker run --rm --env-file .env -p 8000:10000 exam-registration
```

Open `http://localhost:8000`.

## Host on Render

1. Push the project to GitHub.
2. Create a Render Web Service using the Docker runtime.
3. Add `GOOGLE_SHEETS_WEBHOOK_URL` as an environment variable.
4. Deploy.
