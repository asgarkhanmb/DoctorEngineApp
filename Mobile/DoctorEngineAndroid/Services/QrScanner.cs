using DoctorEngineAndroid.Localization;

namespace DoctorEngineAndroid.Services;

/// <summary>
/// QR skan. Android — Google-un hazır skaner ekranı (Play Services, kamera icazəsi tələb etmir);
/// iOS — kamera (AVFoundation); Windows — kodu əl ilə yazmaq.
/// Skan alınmasa (Play Services yoxdur və s.) kodu əl ilə yazmaq təklif olunur.
/// </summary>
public static class QrScanner
{
    /// <returns>Oxunan mətn və ya null (ləğv edildi).</returns>
    public static async Task<string?> ScanAsync()
    {
        try
        {
#if ANDROID
            return await ScanAndroidAsync();
#elif IOS
            return await Platforms.iOS.QrScanViewController.ScanAsync();
#else
            return await ManualAsync();
#endif
        }
        catch (Exception ex)
        {
            CrashLog.Write(ex, "QrScanner");
            return await ManualAsync();
        }
    }

    /// <summary>Kodu əl ilə yazmaq (izləmə kodu, zəmanət kodu və ya link).</summary>
    public static async Task<string?> ManualAsync()
    {
        if (Shell.Current == null) return null;
        var text = await Shell.Current.DisplayPromptAsync(Lang.T("scan_title"), Lang.T("scan_manual"),
            Lang.T("common_open"), Lang.T("common_cancel"), maxLength: 300);
        return string.IsNullOrWhiteSpace(text) ? null : text.Trim();
    }

#if ANDROID
    private static Task<string?> ScanAndroidAsync()
    {
        var tcs = new TaskCompletionSource<string?>();
        var activity = Platform.CurrentActivity ?? throw new InvalidOperationException("Activity yoxdur");
        var options = new Xamarin.Google.MLKit.Vision.CodeScanner.GmsBarcodeScannerOptions.Builder()
            .SetBarcodeFormats(Xamarin.Google.MLKit.Vision.Barcode.Common.Barcode.FormatQrCode)
            .EnableAutoZoom()
            .Build();
        var scanner = Xamarin.Google.MLKit.Vision.CodeScanner.GmsBarcodeScanning.GetClient(activity, options);
        scanner.StartScan()
            .AddOnSuccessListener(new GmsListener(o => tcs.TrySetResult((o as Xamarin.Google.MLKit.Vision.Barcode.Common.Barcode)?.RawValue)))
            .AddOnCanceledListener(new GmsListener(_ => tcs.TrySetResult(null)))
            .AddOnFailureListener(new GmsListener(_ => { }, e => tcs.TrySetException(new Exception(e.Message ?? "scan"))));
        return tcs.Task;
    }

    private sealed class GmsListener : Java.Lang.Object,
        Android.Gms.Tasks.IOnSuccessListener, Android.Gms.Tasks.IOnFailureListener, Android.Gms.Tasks.IOnCanceledListener
    {
        private readonly Action<Java.Lang.Object?> _action;
        private readonly Action<Java.Lang.Exception>? _failure;
        public GmsListener(Action<Java.Lang.Object?> action, Action<Java.Lang.Exception>? failure = null) { _action = action; _failure = failure; }
        public void OnSuccess(Java.Lang.Object? result) => _action(result);
        public void OnFailure(Java.Lang.Exception e) => _failure?.Invoke(e);
        public void OnCanceled() => _action(null);
    }
#endif
}
