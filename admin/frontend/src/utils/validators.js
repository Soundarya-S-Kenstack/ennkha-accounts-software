/**
 * Client-side validation for Indian statutory identifiers and billing fields.
 * Mirrors backend/utils/Validator.php — keep the two in sync.
 * The backend re-validates everything; these give instant inline feedback.
 */

export const PAN_REGEX   = /^[A-Z]{5}[0-9]{4}[A-Z]$/;
export const TAN_REGEX   = /^[A-Z]{4}[0-9]{5}[A-Z]$/;
export const GSTIN_REGEX = /^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][0-9A-Z]Z[0-9A-Z]$/;

/** GST state / UT codes keyed by the 2-digit prefix of a GSTIN. */
export const GST_STATE_CODES = {
  '01': 'Jammu & Kashmir', '02': 'Himachal Pradesh', '03': 'Punjab',
  '04': 'Chandigarh', '05': 'Uttarakhand', '06': 'Haryana', '07': 'Delhi',
  '08': 'Rajasthan', '09': 'Uttar Pradesh', '10': 'Bihar', '11': 'Sikkim',
  '12': 'Arunachal Pradesh', '13': 'Nagaland', '14': 'Manipur', '15': 'Mizoram',
  '16': 'Tripura', '17': 'Meghalaya', '18': 'Assam', '19': 'West Bengal',
  '20': 'Jharkhand', '21': 'Odisha', '22': 'Chhattisgarh', '23': 'Madhya Pradesh',
  '24': 'Gujarat', '25': 'Daman & Diu', '26': 'Dadra & Nagar Haveli',
  '27': 'Maharashtra', '28': 'Andhra Pradesh (Old)', '29': 'Karnataka',
  '30': 'Goa', '31': 'Lakshadweep', '32': 'Kerala', '33': 'Tamil Nadu',
  '34': 'Puducherry', '35': 'Andaman & Nicobar Islands', '36': 'Telangana',
  '37': 'Andhra Pradesh', '38': 'Ladakh', '97': 'Other Territory', '99': 'Centre Jurisdiction',
};

const ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

export const normalizeId = (v) => String(v ?? '').toUpperCase().trim();

export const isPan = (v) => PAN_REGEX.test(normalizeId(v));
export const isTan = (v) => TAN_REGEX.test(normalizeId(v));

/**
 * Official GSTIN check character: base-36 weighted sum over the first 14
 * characters with alternating factors 1 and 2, folding quotient + remainder.
 */
export function gstinChecksum(first14) {
  let sum = 0;
  for (let i = 0; i < 14; i++) {
    const code = ALPHABET.indexOf(first14[i]);
    if (code < 0) return '';
    const product = code * (i % 2 === 0 ? 1 : 2);
    sum += Math.floor(product / 36) + (product % 36);
  }
  return ALPHABET[(36 - (sum % 36)) % 36];
}

/** Full GSTIN check: pattern + state code + embedded PAN + checksum. */
export function isGstin(v) {
  const gst = normalizeId(v);
  if (!GSTIN_REGEX.test(gst)) return false;
  if (!GST_STATE_CODES[gst.slice(0, 2)]) return false;
  if (!isPan(gst.slice(2, 12))) return false;
  return gstinChecksum(gst.slice(0, 14)) === gst[14];
}

/** Human-readable reason a GSTIN is rejected, or '' when it is valid. */
export function gstinError(v) {
  const gst = normalizeId(v);
  if (!gst) return '';
  if (gst.length !== 15) return 'GSTIN must be exactly 15 characters';
  if (!GST_STATE_CODES[gst.slice(0, 2)]) return `'${gst.slice(0, 2)}' is not a valid state code`;
  if (!isPan(gst.slice(2, 12))) return 'Characters 3–12 must be a valid PAN';
  if (gst[13] !== 'Z') return "The 14th character must be 'Z'";
  if (!GSTIN_REGEX.test(gst)) return 'Invalid GSTIN format';
  if (gstinChecksum(gst.slice(0, 14)) !== gst[14]) return 'Checksum character is incorrect';
  return '';
}

export const gstStateName = (v) => GST_STATE_CODES[normalizeId(v).slice(0, 2)] || '';

export const isAadhaar = (v) => /^[0-9]{12}$/.test(String(v ?? '').replace(/\s+/g, ''));

/** Current Indian financial year label, e.g. 2025-26 (starts in April). */
export function currentFinancialYear(date = new Date()) {
  const y = date.getFullYear();
  const start = date.getMonth() >= 3 ? y : y - 1;
  return `${start}-${String((start + 1) % 100).padStart(2, '0')}`;
}

/** Financial-year options centred on the current year, newest first. */
export function financialYearOptions(back = 5, forward = 1) {
  const startYear = Number(currentFinancialYear().slice(0, 4));
  const years = [];
  for (let y = startYear + forward; y >= startYear - back; y--) {
    years.push(`${y}-${String((y + 1) % 100).padStart(2, '0')}`);
  }
  return years;
}

export const isFinancialYear = (v) => {
  const m = /^(\d{4})-(\d{2})$/.exec(String(v ?? '').trim());
  return !!m && (Number(m[1]) + 1) % 100 === Number(m[2]);
};

/** Validates a client form. Returns { field: message }; empty means valid. */
export function validateClient(form) {
  const errors = {};
  if (!String(form.name ?? '').trim()) errors.name = 'Client name is required';
  if (form.pan && !isPan(form.pan)) errors.pan = 'PAN must match AAAAA9999A (e.g. ABCDE1234F)';
  if (form.tan && !isTan(form.tan)) errors.tan = 'TAN must match AAAA99999A (e.g. ABCD12345E)';
  if (form.aadhaar && !isAadhaar(form.aadhaar)) errors.aadhaar = 'Aadhaar must be 12 digits';
  if (form.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email)) errors.email = 'Invalid email address';
  if (form.pin_code && !/^[1-9][0-9]{5}$/.test(String(form.pin_code).trim())) errors.pin_code = 'PIN code must be 6 digits';
  if (form.mobile) {
    const digits = String(form.mobile).replace(/\D+/g, '');
    if (digits.length < 10 || digits.length > 12) errors.mobile = 'Mobile number must be 10 digits';
  }
  if (form.date_of_incorporation) {
    const d = new Date(form.date_of_incorporation);
    if (Number.isNaN(d.getTime())) errors.date_of_incorporation = 'Invalid date';
    else if (d > new Date()) errors.date_of_incorporation = 'Date of Incorporation/Registration cannot be in the future';
  }

  const gstins = Array.isArray(form.gstins) ? form.gstins : [];
  const seen = new Set();
  gstins.forEach((row, i) => {
    const gst = normalizeId(row?.gstin);
    if (!gst) return;
    const err = gstinError(gst);
    if (err) errors[`gstins.${i}`] = err;
    else if (seen.has(gst)) errors[`gstins.${i}`] = 'Duplicate GSTIN';
    else seen.add(gst);
  });

  return errors;
}
