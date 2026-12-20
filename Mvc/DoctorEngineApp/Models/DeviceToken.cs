using System.ComponentModel.DataAnnotations;
using Microsoft.EntityFrameworkCore;

namespace DoctorEngineApp.Models
{
    /// <summary>
    /// Mobil push tokeni: Android — Firebase (FCM), iOS — APNs. Bir istifadəçinin bir neçə cihazı ola bilər.
    /// Token başqa hesabla qeydiyyatdan keçəndə yeni sahibə keçir.
    /// </summary>
    [Index(nameof(Token), IsUnique = true)]
    [Index(nameof(UserName))]
    public class DeviceToken
    {
        public int Id { get; set; }

        [Required, MaxLength(256)]
        public string UserName { get; set; } = string.Empty;

        [Required, MaxLength(512)]
        public string Token { get; set; } = string.Empty;

        /// <summary>android | ios</summary>
        [Required, MaxLength(10)]
        public string Platform { get; set; } = "android";

        [Required, MaxLength(5)]
        public string Lang { get; set; } = "az";

        public DateTime UpdatedAt { get; set; } = DateTime.Now;
    }

    /// <summary>Göndərilmiş xatırlatmalar — eyni xatırlatma iki dəfə getməsin (Key: "res:15", "oil:3:2026-12-01" ...).</summary>
    [Index(nameof(Key), IsUnique = true)]
    public class ReminderLog
    {
        public int Id { get; set; }

        [Required, MaxLength(100)]
        public string Key { get; set; } = string.Empty;

        public DateTime SentAt { get; set; } = DateTime.Now;
    }
}
