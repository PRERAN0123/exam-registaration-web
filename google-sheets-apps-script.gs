const SPREADSHEET_ID = '1cSy89BdsScB7QhfKF0CwaJckUyOIAFOmddusXKtx3E4';
const SHEET_NAME = 'Registrations';
const HEADERS = [
  'Reference',
  'Submitted At',
  'Full Name',
  'Email',
  'Phone',
  'Date of Birth',
  'Gender',
  'Exam / Course',
  'Qualification',
  'Address'
];

function doPost(request) {
  try {
    const data = JSON.parse(request.postData.contents);
    const sheet = getSheet();
    sheet.appendRow([
      data.reference || '',
      data.submittedAt || '',
      data.fullName || '',
      data.email || '',
      data.phone || '',
      data.dob || '',
      data.gender || '',
      data.course || '',
      data.qualification || '',
      data.address || ''
    ]);
    return jsonResponse({ ok: true });
  } catch (error) {
    return jsonResponse({ ok: false, message: error.message });
  }
}

function doGet() {
  return jsonResponse({ ok: true, message: 'Exam registration webhook is active.' });
}

function getSheet() {
  const spreadsheet = SpreadsheetApp.openById(SPREADSHEET_ID);
  let sheet = spreadsheet.getSheetByName(SHEET_NAME);
  if (!sheet) sheet = spreadsheet.insertSheet(SHEET_NAME);

  if (sheet.getLastRow() === 0) {
    sheet.appendRow(HEADERS);
  }
  sheet.getRange(1, 1, 1, HEADERS.length).setValues([HEADERS]);
  sheet.setFrozenRows(1);
  sheet.getRange(1, 1, 1, HEADERS.length).setFontWeight('bold');
  return sheet;
}

function jsonResponse(body) {
  return ContentService
    .createTextOutput(JSON.stringify(body))
    .setMimeType(ContentService.MimeType.JSON);
}
