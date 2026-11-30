import { imageVariants } from './image-variants.js';
import { localURL } from './safe-urls.js';

// Only manifest entries can opt in. Admin/private uploads are never transformed
// through a public endpoint, and unknown URLs retain their existing behaviour.
export function imageAttributes(value, {width = 640, sizes = ''} = {}) {
 const src = localURL(value);
 const image = imageVariants[src];
 if (!src || !image) return {src};
 const targetWidth = Number.isFinite(width) && width > 0 ? width : 640;
 const choice = image.variants.find(variant => variant.width >= targetWidth) || image.variants.at(-1);
 const result = {src:choice.src,width:image.width,height:image.height};
 if (image.variants.length > 1) {
  result.srcset = image.variants.map(variant => `${variant.src} ${variant.width}w`).join(', ');
  if (typeof sizes === 'string' && sizes) result.sizes = sizes;
 }
 return result;
}
