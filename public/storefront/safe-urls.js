const unsafeURLCharacters = /[\u0000-\u0020\u007f\\]/;

// Only root-relative URLs are used for local photos, navigation and form APIs.
// Reject backslashes before the URL parser can turn /\host into //host.
export function localURL(value) {
 if (typeof value !== 'string' || !/^\/(?!\/)/.test(value) || unsafeURLCharacters.test(value)) return '';
 try {
  const parsed = new URL(value, 'https://local.invalid');
  return parsed.origin === 'https://local.invalid' ? value : '';
 } catch {return '';}
}

export function externalURL(value) {
 if (typeof value !== 'string' || unsafeURLCharacters.test(value)) return '';
 try {
  const parsed = new URL(value);
  return ['https:','http:'].includes(parsed.protocol) && !parsed.username && !parsed.password ? parsed.href : '';
 } catch {return '';}
}

export function telephoneURL(value) {
 return typeof value === 'string' && /^tel:\+?\d{8,15}$/.test(value) ? value : '';
}
