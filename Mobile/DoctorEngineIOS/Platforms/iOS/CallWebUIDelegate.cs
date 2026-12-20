using Microsoft.Maui.Handlers;
using Microsoft.Maui.Platform;
using WebKit;

namespace DoctorEngineIOS.Platforms.iOS;

/// <summary>
/// Zəng səhifəsi (WebRTC) üçün WKWebView: səhifə kamera / mikrofon istəyəndə (getUserMedia) icazə verilir,
/// iOS hər dəfə ayrıca soruşmasın. MAUI-nin öz UIDelegate-indən törənir (JS alert/confirm işləməyə davam edir).
/// </summary>
public class CallWebUIDelegate : MauiWebViewUIDelegate
{
    public CallWebUIDelegate(IWebViewHandler handler) : base(handler) { }

    public override void RequestMediaCapturePermission(WKWebView webView, WKSecurityOrigin origin, WKFrameInfo frame,
        WKMediaCaptureType type, Action<WKPermissionDecision> decisionHandler)
        => decisionHandler(WKPermissionDecision.Grant);
}
