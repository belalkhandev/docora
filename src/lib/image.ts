export interface PhotoOptions {
  width?: number;
  height?: number;
  quality?: number;
}

export async function cropToDataUrl(
  file: File,
  { width = 640, height = 800, quality = 0.85 }: PhotoOptions = {},
): Promise<string> {
  const bitmap = await createImageBitmap(file);
  const canvas = document.createElement("canvas");
  canvas.width = width;
  canvas.height = height;
  const context = canvas.getContext("2d");
  if (!context) throw new Error("Image processing is not available.");

  const scale = Math.max(width / bitmap.width, height / bitmap.height);
  const drawWidth = bitmap.width * scale;
  const drawHeight = bitmap.height * scale;
  context.fillStyle = "#ffffff";
  context.fillRect(0, 0, width, height);
  context.drawImage(bitmap, (width - drawWidth) / 2, Math.min(0, (height - drawHeight) * 0.15), drawWidth, drawHeight);
  bitmap.close();

  return canvas.toDataURL("image/jpeg", quality);
}
