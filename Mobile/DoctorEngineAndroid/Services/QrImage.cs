using QRCoder;

namespace DoctorEngineAndroid.Services;

/// <summary>QR kod şəkli (PNG) — zəmanət kartı və s. Şəbəkəsiz yaradılır.</summary>
public static class QrImage
{
    public static ImageSource? From(string? text, int pixelsPerModule = 12)
    {
        if (string.IsNullOrWhiteSpace(text)) return null;
        using var generator = new QRCodeGenerator();
        using var data = generator.CreateQrCode(text, QRCodeGenerator.ECCLevel.M);
        var png = new PngByteQRCode(data).GetGraphic(pixelsPerModule);
        return ImageSource.FromStream(() => new MemoryStream(png));
    }
}
