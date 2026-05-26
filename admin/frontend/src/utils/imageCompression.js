const ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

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
      reject(new Error('Could not read image'));
    };
    image.src = url;
  });
}

function canvasToWebp(canvas, quality) {
  return new Promise((resolve, reject) => {
    canvas.toBlob(blob => {
      if (!blob) {
        reject(new Error('Could not compress image'));
        return;
      }
      resolve(blob);
    }, 'image/webp', quality);
  });
}

export async function compressImageToWebp(file, options = {}) {
  if (!ALLOWED_IMAGE_TYPES.includes(file.type)) {
    throw new Error('Upload JPG, PNG, or WebP images only.');
  }

  const canvasSize = options.canvasSize ?? 1200;
  const padding = options.padding ?? 80;
  const maxContentSize = canvasSize - (padding * 2);
  const quality = options.quality ?? 0.82;
  const image = await loadImage(file);

  const scale = Math.min(1, maxContentSize / image.naturalWidth, maxContentSize / image.naturalHeight);
  const width = Math.max(1, Math.round(image.naturalWidth * scale));
  const height = Math.max(1, Math.round(image.naturalHeight * scale));
  const x = Math.floor((canvasSize - width) / 2);
  const y = Math.floor((canvasSize - height) / 2);

  const canvas = document.createElement('canvas');
  canvas.width = canvasSize;
  canvas.height = canvasSize;

  const context = canvas.getContext('2d');
  if (!context) throw new Error('Could not prepare image compression');

  context.fillStyle = '#ffffff';
  context.fillRect(0, 0, canvasSize, canvasSize);
  context.drawImage(image, x, y, width, height);

  const blob = await canvasToWebp(canvas, quality);
  const filename = file.name.replace(/\.[^.]+$/, '') + '.webp';
  return new File([blob], filename, { type: 'image/webp', lastModified: Date.now() });
}
