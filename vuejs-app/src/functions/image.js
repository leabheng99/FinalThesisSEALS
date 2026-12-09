/**
 * Turn a picked image file into a small square JPEG data URL for a profile photo:
 * centre-cropped to a square and scaled to `size` x `size` (phone photos of several MB
 * become ~15-40 KB, well under the API limit).
 */
export const AVATAR_TYPES = ['image/png', 'image/jpeg', 'image/webp'];
export const AVATAR_MAX_FILE_MB = 10;

export async function fileToAvatarDataUrl(file, size = 256, quality = 0.85) {
  if (!AVATAR_TYPES.includes(file.type)) {
    throw new Error('Please choose a PNG, JPEG or WEBP image.');
  }
  if (file.size > AVATAR_MAX_FILE_MB * 1024 * 1024) {
    throw new Error(`The image is too large (max ${AVATAR_MAX_FILE_MB} MB).`);
  }

  const image = await loadImage(file);
  const side = Math.min(image.naturalWidth, image.naturalHeight);
  const sx = (image.naturalWidth - side) / 2;
  const sy = (image.naturalHeight - side) / 2;

  const canvas = document.createElement('canvas');
  canvas.width = size;
  canvas.height = size;
  const ctx = canvas.getContext('2d');
  // White behind transparent PNGs (JPEG has no transparency)
  ctx.fillStyle = '#fff';
  ctx.fillRect(0, 0, size, size);
  ctx.imageSmoothingQuality = 'high';
  ctx.drawImage(image, sx, sy, side, side, 0, 0, size, size);

  return canvas.toDataURL('image/jpeg', quality);
}

function loadImage(file) {
  return new Promise((resolve, reject) => {
    const url = URL.createObjectURL(file);
    const image = new Image();
    image.onload = () => {
      URL.revokeObjectURL(url);
      resolve(image);
    };
    image.onerror = () => {
      URL.revokeObjectURL(url);
      reject(new Error('This file could not be read as an image.'));
    };
    image.src = url;
  });
}
