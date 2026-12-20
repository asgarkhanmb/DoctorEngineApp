using DoctorEngine.Contracts;
using DoctorEngineApp.Data;
using DoctorEngineApp.Helpers;
using DoctorEngineApp.Localization;
using DoctorEngineApp.Models;
using DoctorEngineApp.Services;
using Microsoft.AspNetCore.Authentication.JwtBearer;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace DoctorEngine.Api.Controllers.V1
{
    /// <summary>
    /// Mobil push tokenləri: tətbiq girişdən sonra (və token yenilənəndə) qeydiyyatdan keçirir, çıxışda silir.
    /// Dil — Accept-Language (bildirişlər həmin dildə gəlir).
    /// </summary>
    [ApiController]
    [Route("api/v1/devices")]
    [Produces("application/json")]
    [IgnoreAntiforgeryToken]
    public class DevicesController : ControllerBase
    {
        private readonly AppDbContext _db;
        private readonly MobilePushService _push;

        public DevicesController(AppDbContext db, MobilePushService push)
        {
            _db = db;
            _push = push;
        }

        /// <summary>Server push üçün qurulubmu (tətbiq: qurulmayıbsa 15 dəqiqəlik yoxlamaya davam edir).</summary>
        [HttpGet("config")]
        public IActionResult Config() => Ok(new { android = _push.FcmConfigured, ios = _push.ApnsConfigured });

        [HttpPost]
        [Authorize(AuthenticationSchemes = JwtBearerDefaults.AuthenticationScheme)]
        public async Task<IActionResult> Register([FromBody] DeviceRegisterRequest request)
        {
            var token = request.Token?.Trim();
            var platform = request.Platform == "ios" ? "ios" : "android";
            if (string.IsNullOrEmpty(token) || token.Length > 512) return BadRequest(new ApiError(L.T("Token düzgün deyil."), 400));

            var me = User.Identity!.Name!;
            var existing = await _db.DeviceTokens.FirstOrDefaultAsync(d => d.Token == token);
            if (existing == null)
                _db.DeviceTokens.Add(existing = new DeviceToken { Token = token });
            existing.UserName = me;          // eyni telefon başqa hesabla daxil olubsa — yeni sahibə keçir
            existing.Platform = platform;
            existing.Lang = L.Lang;
            existing.UpdatedAt = AzTime.Now;
            try { await _db.SaveChangesAsync(); }
            catch (DbUpdateException) { /* eyni anda iki qeydiyyat — unikal indeks */ }
            return NoContent();
        }

        /// <summary>Çıxışda: bu cihaza artıq bildiriş getməsin (token gizlidir — girişsiz də silmək olar).</summary>
        [HttpPost("unregister")]
        public async Task<IActionResult> Unregister([FromBody] DeviceRegisterRequest request)
        {
            if (!string.IsNullOrWhiteSpace(request.Token))
                await _db.DeviceTokens.Where(d => d.Token == request.Token.Trim()).ExecuteDeleteAsync();
            return NoContent();
        }
    }
}
