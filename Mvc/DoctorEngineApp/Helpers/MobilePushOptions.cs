namespace DoctorEngineApp.Helpers
{
    /// <summary>
    /// Mobil push bildirişləri (tətbiq bağlı olanda da dərhal gəlir).
    /// Android — Firebase Cloud Messaging (HTTP v1): Firebase Console → Project settings → Service accounts →
    ///   "Generate new private key" JSON faylı → "MobilePush:Fcm:ServiceAccountFile".
    /// iOS — APNs (token əsaslı): Apple Developer → Keys → "Apple Push Notifications service" .p8 faylı →
    ///   "MobilePush:Apns:KeyFile", KeyId, TeamId; BundleId = tətbiqin ApplicationId-si.
    /// Ayarlar boşdursa — həmin platformaya push göndərilmir (tətbiq 15 dəqiqəlik yoxlama ilə işləyir).
    /// </summary>
    public class MobilePushOptions
    {
        public const string Section = "MobilePush";

        public FcmOptions Fcm { get; set; } = new();
        public ApnsOptions Apns { get; set; } = new();

        public class FcmOptions
        {
            /// <summary>Service account JSON faylının yolu (nisbi — API qovluğuna görə).</summary>
            public string? ServiceAccountFile { get; set; }

            /// <summary>Faylın özü (mühit dəyişəni ilə vermək üçün: MobilePush__Fcm__ServiceAccountJson).</summary>
            public string? ServiceAccountJson { get; set; }
        }

        public class ApnsOptions
        {
            /// <summary>.p8 açar faylı (nisbi — API qovluğuna görə) və ya PrivateKey (mətn).</summary>
            public string? KeyFile { get; set; }
            public string? PrivateKey { get; set; }
            public string? KeyId { get; set; }
            public string? TeamId { get; set; }
            public string BundleId { get; set; } = "az.doctorengine.app";

            /// <summary>false — sandbox (Xcode ilə quraşdırılan test tətbiqi), true — App Store / TestFlight.</summary>
            public bool Production { get; set; }
        }
    }
}
