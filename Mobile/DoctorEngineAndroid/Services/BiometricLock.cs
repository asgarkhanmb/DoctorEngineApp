using DoctorEngineAndroid.Localization;

namespace DoctorEngineAndroid.Services;

/// <summary>
/// Barmaq izi / Face ID ilə giriş: aktivdirsə, tətbiq açılanda və 1 dəqiqədən çox arxa planda qalıb qayıdanda
/// sessiya kilidlənir və biometrik təsdiq istənir (şifrəni yenidən yazmağa ehtiyac qalmır).
/// Android — AndroidX BiometricPrompt, iOS — LocalAuthentication, Windows — Windows Hello.
/// </summary>
public static class BiometricLock
{
    private const string EnabledKey = "biometric_enabled";
    private static DateTime _backgroundAt = DateTime.MinValue;

    public static bool IsEnabled
    {
        get => Preferences.Default.Get(EnabledKey, false);
        set => Preferences.Default.Set(EnabledKey, value);
    }

    /// <summary>Cihazda biometrik (və ya ekran kilidi) qurulubmu.</summary>
    public static async Task<bool> IsAvailableAsync()
    {
        try
        {
#if ANDROID
            var manager = AndroidX.Biometric.BiometricManager.From(Platform.AppContext);
            return manager.CanAuthenticate(Authenticators) == AndroidX.Biometric.BiometricManager.BiometricSuccess;
#elif IOS
            using var ctx = new LocalAuthentication.LAContext();
            return ctx.CanEvaluatePolicy(LocalAuthentication.LAPolicy.DeviceOwnerAuthentication, out _);
#elif WINDOWS
            return await Windows.Security.Credentials.UI.UserConsentVerifier.CheckAvailabilityAsync()
                   == Windows.Security.Credentials.UI.UserConsentVerifierAvailability.Available;
#else
            return false;
#endif
        }
        catch (Exception ex)
        {
            CrashLog.Write(ex, "Biometric.Available");
            return false;
        }
#pragma warning disable CS0162
        await Task.CompletedTask;
#pragma warning restore CS0162
    }

    /// <summary>iOS-da Face ID / Touch ID, Android-də "Barmaq izi" — menyuda göstərilən ad.</summary>
    public static string Name =>
#if IOS
        new LocalAuthentication.LAContext() is var c && c.CanEvaluatePolicy(LocalAuthentication.LAPolicy.DeviceOwnerAuthenticationWithBiometrics, out _)
            && c.BiometryType == LocalAuthentication.LABiometryType.FaceId ? "Face ID" : "Touch ID";
#elif WINDOWS
        "Windows Hello";
#else
        Lang.T("bio_name");
#endif

    public static void OnBackground() => _backgroundAt = DateTime.UtcNow;

    /// <summary>Kilid lazımdırmı (aktivdir, daxil olub, 60 saniyədən çox arxa planda qalıb).</summary>
    public static bool ShouldLock(bool coldStart) =>
        IsEnabled && (coldStart || (_backgroundAt != DateTime.MinValue && DateTime.UtcNow - _backgroundAt > TimeSpan.FromSeconds(60)));

    /// <summary>Biometrik təsdiq. true — uğurlu.</summary>
    public static async Task<bool> AuthenticateAsync(string? reason = null)
    {
        reason ??= Lang.T("bio_reason");
        try
        {
#if ANDROID
            return await AuthenticateAndroidAsync(reason);
#elif IOS
            using var ctx = new LocalAuthentication.LAContext { LocalizedCancelTitle = Lang.T("common_cancel") };
            var (ok, _) = await ctx.EvaluatePolicyAsync(LocalAuthentication.LAPolicy.DeviceOwnerAuthentication, reason);
            return ok;
#elif WINDOWS
            var result = await Windows.Security.Credentials.UI.UserConsentVerifier.RequestVerificationAsync(reason);
            return result == Windows.Security.Credentials.UI.UserConsentVerificationResult.Verified;
#else
            await Task.CompletedTask;
            return true;
#endif
        }
        catch (Exception ex)
        {
            CrashLog.Write(ex, "Biometric.Auth");
            return false;
        }
    }

#if ANDROID
    // Barmaq izi / üz və ya ekran kilidi (PIN / naxış) — biometrik alınmasa ekran kilidi ilə davam etmək olur
    private const int Authenticators = AndroidX.Biometric.BiometricManager.Authenticators.BiometricWeak
                                       | AndroidX.Biometric.BiometricManager.Authenticators.DeviceCredential;

    private static Task<bool> AuthenticateAndroidAsync(string reason)
    {
        var tcs = new TaskCompletionSource<bool>();
        if (Platform.CurrentActivity is not AndroidX.Fragment.App.FragmentActivity activity)
            return Task.FromResult(false);

        var executor = AndroidX.Core.Content.ContextCompat.GetMainExecutor(activity)!;
        var prompt = new AndroidX.Biometric.BiometricPrompt(activity, executor, new Callback(tcs));
        var info = new AndroidX.Biometric.BiometricPrompt.PromptInfo.Builder()
            .SetTitle("DoctorEngine")
            .SetSubtitle(reason)
            .SetAllowedAuthenticators(Authenticators)
            .Build();
        prompt.Authenticate(info);
        return tcs.Task;
    }

    private sealed class Callback : AndroidX.Biometric.BiometricPrompt.AuthenticationCallback
    {
        private readonly TaskCompletionSource<bool> _tcs;
        public Callback(TaskCompletionSource<bool> tcs) => _tcs = tcs;
        public override void OnAuthenticationSucceeded(AndroidX.Biometric.BiometricPrompt.AuthenticationResult result) => _tcs.TrySetResult(true);
        public override void OnAuthenticationError(int errorCode, Java.Lang.ICharSequence errString) => _tcs.TrySetResult(false);
        // OnAuthenticationFailed — barmaq tanınmadı, sistem özü yenidən soruşur (nəticəni gözləyirik)
    }
#endif
}
