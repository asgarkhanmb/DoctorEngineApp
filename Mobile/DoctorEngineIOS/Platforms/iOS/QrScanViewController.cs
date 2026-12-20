using AVFoundation;
using CoreFoundation;
using CoreGraphics;
using Foundation;
using UIKit;

namespace DoctorEngineIOS.Platforms.iOS;

/// <summary>
/// QR skan ekranı (iOS): kamera (AVCaptureSession + metadata output), ortada çərçivə, "Bağla" və "Kodu yaz" düymələri.
/// Kod oxunan kimi titrəyir və bağlanır. Kamera icazəsi yoxdursa — kodu əl ilə yazmaq təklif olunur.
/// </summary>
public class QrScanViewController : UIViewController
{
    private readonly TaskCompletionSource<string?> _tcs = new();
    private AVCaptureSession? _session;
    private AVCaptureVideoPreviewLayer? _preview;
    private bool _done;

    public static async Task<string?> ScanAsync()
    {
        var status = AVCaptureDevice.GetAuthorizationStatus(AVAuthorizationMediaType.Video);
        if (status == AVAuthorizationStatus.NotDetermined)
            status = await AVCaptureDevice.RequestAccessForMediaTypeAsync(AVAuthorizationMediaType.Video)
                ? AVAuthorizationStatus.Authorized : AVAuthorizationStatus.Denied;
        if (status != AVAuthorizationStatus.Authorized || AVCaptureDevice.GetDefaultDevice(AVMediaTypes.Video) == null)
            return await Services.QrScanner.ManualAsync();

        var tcs = new TaskCompletionSource<string?>();
        await MainThread.InvokeOnMainThreadAsync(() =>
        {
            var vc = new QrScanViewController { ModalPresentationStyle = UIModalPresentationStyle.FullScreen };
            vc._tcs.Task.ContinueWith(t => tcs.TrySetResult(t.Result));
            var top = Platform.GetCurrentUIViewController();
            if (top == null) { tcs.TrySetResult(null); return; }
            top.PresentViewController(vc, true, null);
        });
        var result = await tcs.Task;
        return result == "\u0000manual" ? await Services.QrScanner.ManualAsync() : result;
    }

    public override void ViewDidLoad()
    {
        base.ViewDidLoad();
        View!.BackgroundColor = UIColor.Black;

        var device = AVCaptureDevice.GetDefaultDevice(AVMediaTypes.Video);
        var input = device == null ? null : AVCaptureDeviceInput.FromDevice(device, out _);
        _session = new AVCaptureSession();
        if (input != null && _session.CanAddInput(input)) _session.AddInput(input);

        var output = new AVCaptureMetadataOutput();
        if (_session.CanAddOutput(output))
        {
            _session.AddOutput(output);
            output.SetDelegate(new MetadataDelegate(OnCode), DispatchQueue.MainQueue);
            output.MetadataObjectTypes = AVMetadataObjectType.QRCode;
        }

        _preview = new AVCaptureVideoPreviewLayer(_session) { VideoGravity = AVLayerVideoGravity.ResizeAspectFill, Frame = View.Bounds };
        View.Layer.AddSublayer(_preview);

        // Çərçivə
        var frame = new UIView { TranslatesAutoresizingMaskIntoConstraints = false, BackgroundColor = UIColor.Clear };
        frame.Layer.BorderColor = UIColor.White.CGColor;
        frame.Layer.BorderWidth = 3;
        frame.Layer.CornerRadius = 22;
        View.AddSubview(frame);

        var hint = new UILabel
        {
            TranslatesAutoresizingMaskIntoConstraints = false,
            Text = Localization.Lang.T("scan_title"),
            TextColor = UIColor.White,
            Font = UIFont.BoldSystemFontOfSize(18),
            TextAlignment = UITextAlignment.Center
        };
        View.AddSubview(hint);

        var close = MakeButton(Localization.Lang.T("common_close"), () => Finish(null));
        var manual = MakeButton(Localization.Lang.T("scan_manual"), () => Finish("\u0000manual"));
        View.AddSubviews(close, manual);

        var g = View.SafeAreaLayoutGuide;
        NSLayoutConstraint.ActivateConstraints(
        [
            frame.CenterXAnchor.ConstraintEqualTo(View.CenterXAnchor),
            frame.CenterYAnchor.ConstraintEqualTo(View.CenterYAnchor),
            frame.WidthAnchor.ConstraintEqualTo(250),
            frame.HeightAnchor.ConstraintEqualTo(250),
            hint.BottomAnchor.ConstraintEqualTo(frame.TopAnchor, -24),
            hint.LeadingAnchor.ConstraintEqualTo(View.LeadingAnchor, 20),
            hint.TrailingAnchor.ConstraintEqualTo(View.TrailingAnchor, -20),
            close.TopAnchor.ConstraintEqualTo(g.TopAnchor, 12),
            close.TrailingAnchor.ConstraintEqualTo(g.TrailingAnchor, -16),
            manual.BottomAnchor.ConstraintEqualTo(g.BottomAnchor, -24),
            manual.CenterXAnchor.ConstraintEqualTo(View.CenterXAnchor),
        ]);
    }

    private static UIButton MakeButton(string title, Action action)
    {
        var b = new UIButton(UIButtonType.System) { TranslatesAutoresizingMaskIntoConstraints = false };
        b.SetTitle(title, UIControlState.Normal);
        b.SetTitleColor(UIColor.White, UIControlState.Normal);
        b.TitleLabel!.Font = UIFont.BoldSystemFontOfSize(16);
        b.BackgroundColor = UIColor.FromWhiteAlpha(0, 0.45f);
        b.Layer.CornerRadius = 18;
        b.ContentEdgeInsets = new UIEdgeInsets(9, 16, 9, 16);
        b.TouchUpInside += (_, _) => action();
        return b;
    }

    public override void ViewDidLayoutSubviews()
    {
        base.ViewDidLayoutSubviews();
        if (_preview != null) _preview.Frame = View!.Bounds;
    }

    public override void ViewDidAppear(bool animated)
    {
        base.ViewDidAppear(animated);
        // startRunning UI axınını bloklayır — arxa planda
        Task.Run(() => _session?.StartRunning());
    }

    public override void ViewWillDisappear(bool animated)
    {
        base.ViewWillDisappear(animated);
        _session?.StopRunning();
        _tcs.TrySetResult(null);
    }

    private void OnCode(string text)
    {
        if (_done) return;
        try { new UINotificationFeedbackGenerator().NotificationOccurred(UINotificationFeedbackType.Success); } catch { }
        Finish(text);
    }

    private void Finish(string? result)
    {
        if (_done) return;
        _done = true;
        _session?.StopRunning();
        DismissViewController(true, () => _tcs.TrySetResult(result));
    }

    private sealed class MetadataDelegate : AVCaptureMetadataOutputObjectsDelegate
    {
        private readonly Action<string> _onCode;
        public MetadataDelegate(Action<string> onCode) => _onCode = onCode;

        public override void DidOutputMetadataObjects(AVCaptureMetadataOutput captureOutput, AVMetadataObject[] metadataObjects, AVCaptureConnection connection)
        {
            foreach (var o in metadataObjects)
                if (o is AVMetadataMachineReadableCodeObject code && !string.IsNullOrEmpty(code.StringValue))
                {
                    _onCode(code.StringValue);
                    return;
                }
        }
    }
}
