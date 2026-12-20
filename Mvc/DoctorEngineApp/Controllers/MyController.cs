using DoctorEngineApp.Services.Interfaces;
using Microsoft.AspNetCore.Mvc;

namespace DoctorEngineApp.Controllers
{
    /// <summary>
    /// Kabinet (/My#...): qaraj, təmirlər, zəmanət kartları, bildirişlər, videolar, rəylər, QR skan — mobil tətbiqdəki funksiyalar.
    /// Məzmunu wwwroot/js/features/de-features.js qurur (JS saytdakı ilə eyni fayl) və /api/v1/... endpointlərinə
    /// cookie + CSRF tokeni ilə müraciət edir (Controllers/Api/V1).
    /// Paylaşılan / QR linkləri (/track/?c=, /warranty/?c=, /reel/?id=) buraya yönəldilir.
    /// </summary>
    public class MyController : Controller
    {
        private readonly IContactInfoService _contact;
        private readonly IMapService _map;
        private readonly IWhatsappService _whatsapp;

        public MyController(IContactInfoService contact, IMapService map, IWhatsappService whatsapp)
        {
            _contact = contact;
            _map = map;
            _whatsapp = whatsapp;
        }

        [HttpGet("/My")]
        public async Task<IActionResult> Index()
        {
            // Təmir səhifəsindəki "Yol göstər", "Zəng et", WhatsApp üçün
            object? map = null, contact = null, whatsApp = null;
            try { var m = await _map.GetSingleAsync(); if (m != null) map = new { address = m.Address, mapUrl = m.MapUrl }; } catch { }
            try { var c = await _contact.GetFirstAsync(); contact = new { address = c.Address, phone = c.Phone, whatsApp = c.WhatsApp }; } catch { }
            try { var w = await _whatsapp.GetAsync(); if (w != null) whatsApp = new { phoneNumber = w.PhoneNumber }; } catch { }
            ViewData["Home"] = System.Text.Json.JsonSerializer.Serialize(new { map, contact, whatsApp });
            return View();
        }

        // Paylaşılan / QR linkləri — tətbiqdəki ilə eyni ünvanlar
        [HttpGet("/track")]
        public IActionResult Track(string? c) => Redirect("/My#track/" + Uri.EscapeDataString(c ?? ""));

        [HttpGet("/warranty")]
        public IActionResult Warranty(string? c) => Redirect("/My#warranty/" + Uri.EscapeDataString(c ?? ""));

        [HttpGet("/reel")]
        public IActionResult Reel(int? id) => Redirect(id is > 0 ? "/My#reel/" + id : "/My#reels");
    }
}
