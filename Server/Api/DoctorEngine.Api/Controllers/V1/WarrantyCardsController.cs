using DoctorEngine.Contracts;
using DoctorEngineApp.Data;
using DoctorEngineApp.Localization;
using DoctorEngineApp.Services;
using Microsoft.AspNetCore.Authentication.JwtBearer;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace DoctorEngine.Api.Controllers.V1
{
    /// <summary>
    /// Rəqəmsal zəmanət kartı: tətbiqdə QR kodla göstərilir, PDF kimi yüklənir, bitməyə yaxın xatırlatma gəlir.
    /// Kart kodu təxmin edilə bilməz (10 simvol) — kodla baxmaq girişsiz mümkündür (QR / PDF-dəki link).
    /// </summary>
    [ApiController]
    [Route("api/v1/warranty-cards")]
    [Produces("application/json")]
    [IgnoreAntiforgeryToken]
    public class WarrantyCardsController : ControllerBase
    {
        private readonly AppDbContext _db;
        private readonly IConfiguration _config;

        public WarrantyCardsController(AppDbContext db, IConfiguration config)
        {
            _db = db;
            _config = config;
        }

        private string? Me => User.Identity?.IsAuthenticated == true ? User.Identity.Name : null;
        private string Site => (_config["Site:BaseUrl"] ?? "https://doctorengine.az").TrimEnd('/');

        /// <summary>Mənim zəmanətlərim — ən yenidən.</summary>
        [HttpGet("mine")]
        [Authorize(AuthenticationSchemes = JwtBearerDefaults.AuthenticationScheme)]
        public async Task<ActionResult<IReadOnlyList<WarrantyCardDto>>> Mine()
        {
            var me = Me!;
            var list = await _db.Warranties.Include(w => w.Items).Where(w => w.UserName == me && !w.SoftDeleted)
                .OrderByDescending(w => w.Id).ToListAsync();
            foreach (var w in list) await WarrantyCards.EnsureCodeAsync(_db, w);
            return Ok(list.Select(w => WarrantyCards.ToCard(w, me, Site)).ToList());
        }

        /// <summary>Kodla (QR): GET api/v1/warranty-cards/ABCD234XYZ</summary>
        [HttpGet("{code}")]
        public async Task<ActionResult<WarrantyCardDto>> Get(string code)
        {
            var c = WarrantyCards.Normalize(code);
            var w = c == null ? null : await _db.Warranties.AsNoTracking().Include(x => x.Items).FirstOrDefaultAsync(x => x.Code == c && !x.SoftDeleted);
            if (w == null) return Error(404, L.T("Zəmanət tapılmadı."));
            return Ok(WarrantyCards.ToCard(w, Me, Site));
        }

        /// <summary>Kartı hesabıma əlavə et (QR skan / kodu yazmaqla). Artıq başqasınındırsa — 409.</summary>
        [HttpPost("claim")]
        [Authorize(AuthenticationSchemes = JwtBearerDefaults.AuthenticationScheme)]
        public async Task<ActionResult<WarrantyCardDto>> Claim([FromBody] ClaimWarrantyRequest request)
        {
            var c = WarrantyCards.Normalize(request.Code);
            var w = c == null ? null : await _db.Warranties.Include(x => x.Items).FirstOrDefaultAsync(x => x.Code == c && !x.SoftDeleted);
            if (w == null) return Error(404, L.T("Zəmanət tapılmadı."));
            var me = Me!;
            if (w.UserName != null && !string.Equals(w.UserName, me, StringComparison.OrdinalIgnoreCase))
                return Error(409, L.T("Bu zəmanət artıq başqa hesaba bağlıdır."));
            w.UserName = me;
            await _db.SaveChangesAsync();
            return Ok(WarrantyCards.ToCard(w, me, Site));
        }

        /// <summary>QR kodun şəkli (PNG) — saytda kartı göstərmək üçün.</summary>
        [HttpGet("{code}/qr")]
        [ResponseCache(Duration = 86400)]
        public IActionResult Qr(string code)
        {
            var c = WarrantyCards.Normalize(code);
            if (c == null) return NotFound();
            using var gen = new QRCoder.QRCodeGenerator();
            using var data = gen.CreateQrCode(WarrantyCards.QrText(Site, c), QRCoder.QRCodeGenerator.ECCLevel.M);
            return File(new QRCoder.PngByteQRCode(data).GetGraphic(10), "image/png");
        }

        /// <summary>PDF (A4) — saytdakı sənədlə eyni şablon, QR kod ilə.</summary>
        [HttpGet("{code}/pdf")]
        [Produces("application/pdf")]
        public async Task<IActionResult> Pdf(string code)
        {
            var c = WarrantyCards.Normalize(code);
            var w = c == null ? null : await _db.Warranties.AsNoTracking().Include(x => x.Items).FirstOrDefaultAsync(x => x.Code == c && !x.SoftDeleted);
            if (w == null) return Error(404, L.T("Zəmanət tapılmadı."));
            return new Rotativa.AspNetCore.ViewAsPdf("~/Views/Warranty/Print.cshtml", w)
            {
                FileName = $"zemanet_{w.Code}.pdf",
                PageSize = Rotativa.AspNetCore.Options.Size.A4,
                PageOrientation = Rotativa.AspNetCore.Options.Orientation.Portrait,
                PageMargins = new Rotativa.AspNetCore.Options.Margins(10, 10, 10, 10)
            };
        }

        private ObjectResult Error(int code, string message) => StatusCode(code, new ApiError(message, code));
    }
}
