using System.Security.Cryptography;
using DoctorEngine.Contracts;
using DoctorEngineApp.Data;
using DoctorEngineApp.Helpers;
using DoctorEngineApp.Models;
using Microsoft.EntityFrameworkCore;

namespace DoctorEngineApp.Services
{
    /// <summary>Rəqəmsal zəmanət kartı: kod (QR), müddətlər, sahib.</summary>
    public static class WarrantyCards
    {
        // Qarışdırıla bilən simvollar yoxdur (0/O, 1/I/L)
        private const string Alphabet = "ABCDEFGHJKMNPQRSTUVWXYZ23456789";
        public const int CodeLength = 10;

        public static string NewCode() =>
            string.Create(CodeLength, 0, (span, _) =>
            {
                for (var i = 0; i < span.Length; i++) span[i] = Alphabet[RandomNumberGenerator.GetInt32(Alphabet.Length)];
            });

        public static string? Normalize(string? code)
        {
            var c = (code ?? "").Trim().ToUpperInvariant().Replace("-", "").Replace(" ", "");
            return c.Length == CodeLength && c.All(Alphabet.Contains) ? c : null;
        }

        /// <summary>Köhnə sənədlərin kodu yoxdursa — yaradılır.</summary>
        public static async Task EnsureCodeAsync(AppDbContext db, Warranty w)
        {
            if (!string.IsNullOrEmpty(w.Code)) return;
            for (var i = 0; i < 5; i++)
            {
                var code = NewCode();
                if (await db.Warranties.AnyAsync(x => x.Code == code)) continue;
                await db.Warranties.Where(x => x.Id == w.Id && x.Code == null).ExecuteUpdateAsync(s => s.SetProperty(x => x.Code, code));
                w.Code = await db.Warranties.Where(x => x.Id == w.Id).Select(x => x.Code).FirstAsync();
                return;
            }
        }

        /// <summary>Kartın sahibi: istifadəçi adı (və ya email) birbaşa; yoxdursa telefon nömrəsi ilə edilmiş rezervasiyanın sahibi.</summary>
        public static async Task<string?> ResolveOwnerAsync(AppDbContext db, string? userNameOrEmail, string? phone)
        {
            var u = userNameOrEmail?.Trim().TrimStart('@');
            if (!string.IsNullOrEmpty(u))
            {
                var name = await db.Users.Where(x => x.UserName == u || x.Email == u).Select(x => x.UserName).FirstOrDefaultAsync();
                if (name != null) return name;
            }
            var p = Digits(phone);
            if (p.Length >= 7)
            {
                var tail = p.Length >= 9 ? p[^9..] : p;   // son 9 rəqəm (994 / 0 prefiksindən asılı olmasın)
                var candidates = await db.Reservations.AsNoTracking().Where(r => r.UserName != null && r.Phone != null)
                    .OrderByDescending(r => r.Id).Select(r => new { r.Phone, r.UserName }).Take(5000).ToListAsync();
                return candidates.FirstOrDefault(c => Digits(c.Phone).EndsWith(tail))?.UserName;
            }
            return null;
        }

        private static string Digits(string? s) => new((s ?? "").Where(char.IsDigit).ToArray());

        public static DateTime ExpiresAt(Warranty w, WarrantyItem i) => w.CreatedDate.Date.AddMonths(i.WarrantyMonth);

        public static string QrText(string siteUrl, string code) => $"{siteUrl.TrimEnd('/')}/warranty/?c={code}";

        public static WarrantyCardDto ToCard(Warranty w, string? me, string siteUrl)
        {
            var today = AzTime.Now.Date;
            var items = (w.Items ?? new()).OrderBy(i => i.Id).Select(i =>
            {
                var exp = ExpiresAt(w, i);
                var days = (exp - today).Days;
                return new WarrantyCardItemDto(i.PartName, i.WarrantyMonth, exp.ToString("yyyy-MM-dd"), Math.Max(0, days), days <= 0);
            }).ToList();
            var last = (w.Items ?? new()).Select(i => ExpiresAt(w, i)).DefaultIfEmpty(w.CreatedDate.Date).Max();
            var left = (last - today).Days;
            var state = left <= 0 ? "expired" : left <= 30 ? "soon" : "active";
            return new WarrantyCardDto(w.Id, w.Code ?? "", w.CustomerFullName ?? "", w.VehicleModel ?? "", w.VehicleYear, w.Vin,
                w.Terms ?? "", w.CreatedDate.ToString("yyyy-MM-dd"), last.ToString("yyyy-MM-dd"), Math.Max(0, left), state,
                items, QrText(siteUrl, w.Code ?? ""), me != null && string.Equals(w.UserName, me, StringComparison.OrdinalIgnoreCase));
        }
    }
}
