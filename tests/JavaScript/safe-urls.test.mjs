import assert from 'node:assert/strict';
import test from 'node:test';
import { localURL, externalURL, telephoneURL } from '../../public/storefront/safe-urls.js';

test('local photos and form endpoints cannot escape to a different origin', () => {
 for (const value of ['/orders','/storage/admin-uploads/photo.webp','/language/ru','/photo%20one.jpg','/?q=kashta#katalog']) {
  assert.equal(localURL(value),value);
 }
 for (const value of [null,{},'orders','https://evil.test/orders','//evil.test/photo.jpg','/\\evil.test/photo.jpg','/\tevil.test/photo.jpg','/\nevil.test/photo.jpg','/photo\u0000.jpg','javascript:alert(1)','data:image/svg+xml,test']) {
  assert.equal(localURL(value),'',JSON.stringify(value));
 }
});

test('external credits and social links reject scripts and deceptive browser URL parsing', () => {
 assert.equal(externalURL('https://t.me/gulzoda_bot?start=shop'),'https://t.me/gulzoda_bot?start=shop');
 assert.equal(externalURL('https://www.pexels.com/license/'),'https://www.pexels.com/license/');
 assert.equal(externalURL('http://example.test/source'),'http://example.test/source');
 for (const value of [null,{},'/relative','//evil.test','javascript:alert(1)','data:text/html,test','https://evil.test\\@t.me/channel','https://name:secret@t.me/channel','https://t.me/\nchannel',' https://t.me/channel']) {
  assert.equal(externalURL(value),'',JSON.stringify(value));
 }
});

test('telephone actions accept only a bounded telephone number', () => {
 assert.equal(telephoneURL('tel:+998901234567'),'tel:+998901234567');
 assert.equal(telephoneURL('tel:901234567'),'tel:901234567');
 for (const value of [null,'javascript:alert(1)','tel:+998901234567;phone-context=evil','tel:123','tel:+1234567890123456','tel:+998 90 123 45 67']) {
  assert.equal(telephoneURL(value),'',JSON.stringify(value));
 }
});
