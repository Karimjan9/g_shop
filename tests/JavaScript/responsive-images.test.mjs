import assert from 'node:assert/strict';
import fs from 'node:fs';
import test from 'node:test';
import { createHash } from 'node:crypto';
import { imageAttributes } from '../../public/storefront/responsive-images.js';
import { imageVariants, brandIcons } from '../../public/storefront/image-variants.js';

const publicRoot = new URL('../../public/', import.meta.url);

test('responsive choices fit the requested display size and retain intrinsic aspect ratio', () => {
 const [source, image] = Object.entries(imageVariants).find(([key,value]) => !key.includes('logo') && value.variants.length > 1);
 const attrs = imageAttributes(source,{width:600,sizes:'(max-width:640px) 50vw, 300px'});
 assert.equal(attrs.src,image.variants.find(copy => copy.width >= 600)?.src || image.variants.at(-1).src);
 assert.equal(attrs.width,image.width);
 assert.equal(attrs.height,image.height);
 assert.equal(attrs.sizes,'(max-width:640px) 50vw, 300px');
 assert.match(attrs.srcset,/320w/);
 assert.equal(imageAttributes(source,{width:10000}).src,image.variants.at(-1).src);
 assert.equal(imageAttributes(source,{width:NaN}).src,imageAttributes(source).src);
});

test('approved artwork uses its complete original geometry and one high quality copy', () => {
 const attrs = imageAttributes('/design/gulzoda/assets/approved-atelier-reference.png',{width:921});
 assert.equal(attrs.width,921);
 assert.equal(attrs.height,1708);
 assert.equal(attrs.srcset,undefined);
 assert.match(attrs.src,/approved-atelier-reference-[a-f0-9]+-921\.webp$/);
});

test('unknown images keep safe originals and malformed URLs cannot bypass URL policy', () => {
 assert.deepEqual(imageAttributes('/storage/admin-uploads/new.jpg'),{src:'/storage/admin-uploads/new.jpg'});
 assert.deepEqual(imageAttributes('/unknown.jpg?cache=1'),{src:'/unknown.jpg?cache=1'});
 for (const value of ['https://example.test/image.jpg','//evil.test/x','/\\evil.test/x','javascript:alert(1)',null,{}]) {
  assert.deepEqual(imageAttributes(value),{src:''});
 }
});

test('all responsive resources and small PNG icons are local files that exist', () => {
 for (const [source,image] of Object.entries(imageVariants)) {
  assert.ok(fs.existsSync(new URL(source.slice(1),publicRoot)),source);
  let previous = 0;
  for (const copy of image.variants) {
   assert.ok(copy.src.startsWith('/storefront/optimized/') || copy.src === source);
   assert.ok(copy.width > previous && copy.width <= image.width);
   assert.ok(Math.abs(copy.height/copy.width-image.height/image.width) < .01);
   assert.equal(fs.statSync(new URL(copy.src.slice(1),publicRoot)).size,copy.bytes);
   previous = copy.width;
  }
 }
 for (const src of Object.values(brandIcons)) {
  assert.match(src,/^\/storefront\/optimized\/.+\.png$/);
  assert.ok(fs.existsSync(new URL(src.slice(1),publicRoot)));
 }
});

test('original bytes still match the recorded source hashes', () => {
 const report = JSON.parse(fs.readFileSync(new URL('../../docs/performance/2026-11-30/image-optimization.json',import.meta.url),'utf8'));
 assert.ok(report.source_count > 40);
 for (const item of report.items) {
  const original = fs.readFileSync(new URL(item.source.slice(1),publicRoot));
  assert.equal(createHash('sha256').update(original).digest('hex'),item.sha256,item.source);
 }
 const hero = report.items.find(item => item.source.includes('approved-atelier-reference'));
 assert.ok(hero.variants[0].bytes < hero.bytes * .2);
 assert.ok(report.card_320_bytes < report.source_bytes * .15);
});
