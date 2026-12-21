const MAX_PIXELS = 600;
const MAX_FILE_BYTES = 10 * 1024 * 1024;
const MAX_DATA_LENGTH = 400_000;

export const LOGO_HEIGHT = { min: 8, max: 40, initial: 18 };

export async function readLogo(file: File): Promise<string> {
  if (file.size > MAX_FILE_BYTES) throw new Error("The logo must be 10 MB or smaller");
  const url = URL.createObjectURL(file);

  try {
    const image = new Image();
    image.src = url;
    await image.decode().catch(() => {
      throw new Error("This file could not be read as an image");
    });
    const width = image.naturalWidth || MAX_PIXELS;
    const height = image.naturalHeight || MAX_PIXELS;
    const fit = MAX_PIXELS / Math.max(width, height);
    const scale = file.type === "image/svg+xml" ? fit : Math.min(1, fit);
    const canvas = document.createElement("canvas");
    canvas.width = Math.max(1, Math.round(width * scale));
    canvas.height = Math.max(1, Math.round(height * scale));
    canvas.getContext("2d")?.drawImage(image, 0, 0, canvas.width, canvas.height);
    const data = canvas.toDataURL("image/webp", 0.92);
    if (data.length > MAX_DATA_LENGTH) throw new Error("This logo is too detailed. Try a simpler or smaller image");

    return data;
  } finally {
    URL.revokeObjectURL(url);
  }
}
