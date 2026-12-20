using DoctorEngineApp.Data;
using DoctorEngineApp.Helpers;
using DoctorEngineApp.Models;
using Microsoft.EntityFrameworkCore;

namespace DoctorEngineApp.Services
{
    /// <summary>
    /// Tətbiq bildirişləri: "ürək" bölməsinə yazır (AppNotification) və istifadəçinin bütün cihazlarına
    /// dərhal push göndərir (FCM / APNs). Push mətni hər cihazın dilində qurulur (az/en/ru/tr).
    /// Push qurulmayıbsa — yalnız bazaya yazılır (tətbiq onu növbəti yoxlamada göstərir).
    /// </summary>
    public class AppNotifier
    {
        public const string SystemActor = "doctorengine";   // sistem bildirişlərinin "müəllifi"

        private readonly AppDbContext _db;
        private readonly MobilePushService _push;
        private readonly ILogger<AppNotifier> _logger;

        public AppNotifier(AppDbContext db, MobilePushService push, ILogger<AppNotifier> logger)
        {
            _db = db;
            _push = push;
            _logger = logger;
        }

        /// <summary>Bildiriş yaradır və push göndərir. Özünə bildiriş göndərilmir.</summary>
        public async Task NotifyAsync(string to, string type, string actor = SystemActor, int? reelId = null, int? commentId = null,
                                      string? snippet = null, int? refId = null, string? refCode = null, string[]? args = null)
        {
            if (string.IsNullOrWhiteSpace(to) || string.Equals(to, actor, StringComparison.OrdinalIgnoreCase)) return;

            var n = new AppNotification
            {
                UserName = to,
                ActorUserName = actor,
                Type = type,
                ReelId = reelId,
                CommentId = commentId,
                Snippet = snippet is { Length: > 200 } ? snippet[..199] + "…" : snippet,
                RefId = refId,
                RefCode = refCode,
                CreatedDate = AzTime.Now
            };
            _db.Notifications.Add(n);
            await _db.SaveChangesAsync();

            if (!_push.IsConfigured) return;
            try
            {
                var actorName = actor == SystemActor ? "DoctorEngine"
                    : await _db.Users.Where(u => u.UserName == actor).Select(u => u.FullName).FirstOrDefaultAsync() ?? actor;
                var unread = await _db.Notifications.CountAsync(x => x.UserName == to && !x.IsRead);
                var data = new Dictionary<string, string> { ["type"] = type, ["nid"] = n.Id.ToString(), ["tag"] = type + ":" + (refId ?? reelId ?? n.Id) };
                if (reelId != null) data["reel"] = reelId.Value.ToString();
                if (commentId != null) data["comment"] = commentId.Value.ToString();
                if (refId != null) data["ref"] = refId.Value.ToString();
                if (refCode != null) data["code"] = refCode;

                await PushToUsersAsync([to], lang =>
                {
                    var (title, body) = PushTexts.For(type, lang, actorName, snippet, refCode, args ?? []);
                    return new MobilePushMessage(title, body, data, unread);
                });
            }
            catch (Exception ex)
            {
                _logger.LogWarning(ex, "Push göndərilmədi ({Type} → {User})", type, to);
            }
        }

        /// <summary>İstifadəçilərin bütün cihazlarına push (mətn cihazın dilində). Etibarsız tokenlər silinir.</summary>
        public async Task PushToUsersAsync(IReadOnlyCollection<string> users, Func<string, MobilePushMessage> message, CancellationToken ct = default)
        {
            if (!_push.IsConfigured || users.Count == 0) return;
            var devices = await _db.DeviceTokens.AsNoTracking().Where(d => users.Contains(d.UserName)).ToListAsync(ct);
            if (devices.Count == 0) return;

            var cache = new Dictionary<string, MobilePushMessage>();
            var dead = new List<int>();
            foreach (var d in devices)
            {
                if (!cache.TryGetValue(d.Lang, out var m)) cache[d.Lang] = m = message(d.Lang);
                if (!await _push.SendAsync(d.Platform, d.Token, m, ct)) dead.Add(d.Id);
            }
            if (dead.Count > 0)
                await _db.DeviceTokens.Where(d => dead.Contains(d.Id)).ExecuteDeleteAsync(ct);
        }
    }

    /// <summary>Push mətnləri dörd dildə (tətbiqdəki bildiriş siyahısı mətni özü qurur — bu yalnız panel üçündür).</summary>
    public static class PushTexts
    {
        private static string Pick(string lang, string az, string en, string ru, string tr) => lang switch
        {
            "en" => en,
            "ru" => ru,
            "tr" => tr,
            _ => az
        };

        public static string Stage(string? stage, string lang) => stage switch
        {
            RepairStages.Received => Pick(lang, "Qəbul edildi", "Received", "Принят", "Teslim alındı"),
            RepairStages.Diagnostics => Pick(lang, "Diaqnostika", "Diagnostics", "Диагностика", "Arıza tespiti"),
            RepairStages.InRepair => Pick(lang, "Təmirdə", "In repair", "В ремонте", "Tamirde"),
            RepairStages.Ready => Pick(lang, "Hazırdır", "Ready", "Готов", "Hazır"),
            _ => stage ?? ""
        };

        /// <param name="args">Tipə görə: repair_stage [xidmət, qeyd]; reservation_reminder [xidmət, saat];
        /// vehicle_due [maşın, oil|service, tarix/km]; warranty_expiring [detal, gün]; review_request [xidmət].</param>
        public static (string Title, string Body) For(string type, string lang, string actor, string? snippet, string? refCode, string[] args)
        {
            string A(int i) => i < args.Length ? args[i] : "";
            var s = string.IsNullOrWhiteSpace(snippet) ? "" : ": " + snippet;
            return type switch
            {
                "reel_like" => ("DoctorEngine", actor + Pick(lang, " videonuzu bəyəndi", " liked your video", " понравилось ваше видео", " videonuzu beğendi")),
                "reel_comment" => ("DoctorEngine", actor + Pick(lang, " videonuza rəy yazdı", " commented on your video", " прокомментировал(а) ваше видео", " videonuza yorum yaptı") + s),
                "comment_reply" => ("DoctorEngine", actor + Pick(lang, " rəyinizə cavab verdi", " replied to your comment", " ответил(а) на ваш комментарий", " yorumunuza yanıt verdi") + s),
                "comment_like" => ("DoctorEngine", actor + Pick(lang, " rəyinizi bəyəndi", " liked your comment", " понравился ваш комментарий", " yorumunuzu beğendi") + s),
                "repair_stage" => (A(0) + " · " + Stage(refCode, lang), (refCode switch
                {
                    RepairStages.Received => Pick(lang, "Avtomobiliniz qəbul edildi.", "Your car has been received.", "Ваш автомобиль принят.", "Aracınız teslim alındı."),
                    RepairStages.Diagnostics => Pick(lang, "Diaqnostika başladı.", "Diagnostics has started.", "Началась диагностика.", "Arıza tespiti başladı."),
                    RepairStages.InRepair => Pick(lang, "Avtomobiliniz təmirdədir.", "Your car is being repaired.", "Ваш автомобиль в ремонте.", "Aracınız tamirde."),
                    RepairStages.Ready => Pick(lang, "Avtomobiliniz hazırdır! Gəlib götürə bilərsiniz.", "Your car is ready for pickup!", "Ваш автомобиль готов! Можете забрать.", "Aracınız hazır! Teslim alabilirsiniz."),
                    _ => ""
                }) + (string.IsNullOrWhiteSpace(A(1)) ? "" : " " + A(1))),
                "reservation_reminder" => (Pick(lang, "Sabah rezervasiyanız var", "Your appointment is tomorrow", "Завтра у вас запись", "Yarın randevunuz var"),
                    $"{A(0)} · {A(1)}"),
                "vehicle_due" => (A(0), A(1) == "oil"
                    ? Pick(lang, "Yağ dəyişmə vaxtı çatır", "Oil change is due soon", "Скоро замена масла", "Yağ değişim zamanı yaklaşıyor") + " (" + A(2) + ")"
                    : Pick(lang, "Texniki baxım vaxtı çatır", "Maintenance is due soon", "Скоро техобслуживание", "Bakım zamanı yaklaşıyor") + " (" + A(2) + ")"),
                "warranty_expiring" => (Pick(lang, "Zəmanət bitir", "Warranty expiring", "Гарантия заканчивается", "Garanti bitiyor"),
                    A(0) + " — " + Pick(lang, $"{A(1)} gün qalıb", $"{A(1)} days left", $"осталось дней: {A(1)}", $"{A(1)} gün kaldı")),
                "review_request" => (Pick(lang, "Təmir necə oldu?", "How was the repair?", "Как прошёл ремонт?", "Tamir nasıldı?"),
                    Pick(lang, "Xidmətimizi 1–5 ulduzla qiymətləndirin", "Rate our service from 1 to 5 stars", "Оцените нашу работу от 1 до 5 звёзд", "Hizmetimizi 1–5 yıldızla değerlendirin") + (A(0) == "" ? "" : ": " + A(0))),
                "review_new" => (Pick(lang, "Yeni rəy", "New review", "Новый отзыв", "Yeni yorum"), actor + s),
                "review_approved" => (Pick(lang, "Rəyiniz dərc olundu", "Your review is published", "Ваш отзыв опубликован", "Yorumunuz yayınlandı"),
                    Pick(lang, "Təşəkkür edirik!", "Thank you!", "Спасибо!", "Teşekkür ederiz!")),
                _ => ("DoctorEngine", snippet ?? "")
            };
        }
    }
}
