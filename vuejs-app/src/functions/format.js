const dateTimeFormatter = new Intl.DateTimeFormat('en-GB', {
  day: '2-digit',
  month: 'short',
  year: 'numeric',
  hour: '2-digit',
  minute: '2-digit',
});

export function formatDateTime(value) {
  if (!value) return '-';
  const date = new Date(value);
  return Number.isNaN(date.getTime()) ? '-' : dateTimeFormatter.format(date);
}

// "2026-10-16" -> "16-10-2026" (day-month-year, as printed on Cambodian invoices)
export function formatDate(value) {
  if (!value) return '-';
  const [y, m, d] = String(value).slice(0, 10).split('-');
  return d && m && y ? `${d}-${m}-${y}` : '-';
}

// Today in local time as YYYY-MM-DD (not UTC, which can be "yesterday" in the morning in Cambodia)
export function today() {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

export function firstDayOfMonth() {
  return `${today().slice(0, 8)}01`;
}

// Length of one teaching session in minutes ("17:30"–"19:00" => 90)
export function sessionMinutes({ start_time, end_time }) {
  const toMinutes = (t) => {
    const [h, m] = (t || "0:0").split(":").map(Number);
    return h * 60 + m;
  };
  return Math.max(0, toMinutes(end_time) - toMinutes(start_time));
}

export function formatNumber(value) {
  return new Intl.NumberFormat('en-US').format(Number(value) || 0);
}

const usd = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

// 45 -> "$45.00"
export function formatMoney(value) {
  const n = Number(value) || 0;
  return `${n < 0 ? '-' : ''}$${usd.format(Math.abs(n))}`;
}

// 45 USD at 4070 -> "183,150 ៛" (riel has no cents; rounded to the nearest 100 like cash)
export function formatKhr(usdAmount, rate) {
  const riel = Math.round(((Number(usdAmount) || 0) * (Number(rate) || 0)) / 100) * 100;
  return `${new Intl.NumberFormat('en-US').format(riel)} ៛`;
}

// Random key sent with each payment so a double click / retry is never recorded twice
export function newIdempotencyKey() {
  if (globalThis.crypto?.randomUUID) return globalThis.crypto.randomUUID();
  return `k-${Date.now()}-${Math.random().toString(36).slice(2)}-${Math.random().toString(36).slice(2)}`;
}

export function daysLabel(days = []) {
  const short = ['', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
  const sorted = [...days].sort((a, b) => a - b);
  if (sorted.length >= 3 && sorted[sorted.length - 1] - sorted[0] === sorted.length - 1) {
    return `${short[sorted[0]]}–${short[sorted[sorted.length - 1]]}`;
  }
  return sorted.map((d) => short[d]).join(', ') || '-';
}
