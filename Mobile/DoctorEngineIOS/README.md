# DoctorEngine — iOS tətbiqi (.NET MAUI, .NET 10)

**iPhone / iPad** tətbiqi. Android tətbiqi ayrıca layihədir: `Mobile/DoctorEngineAndroid`.
İki layihə tam ayrıdır — ortaq kod yoxdur, dəyişikliyi (ekranlar, DTO-lar, tərcümələr) hər ikisinə edin.

Visual Studio-da açmaq üçün: `Mobile/DoctorEngineIOS/DoctorEngineIOS.slnx`.
Tətbiq **API**-yə qoşulur: `Server/Api/DoctorEngine.Api`.

## Server ünvanı
- **Debug**: `http://localhost:5020` (simulyator kompüterin özündədir). Profil ekranının altında dəyişmək olar.
- **Release**: `Services/AppConfig.cs` → `ProductionUrl` (`https://api.doctorengine.az`).
- **Test (iPhone eyni Wi-Fi-da)**: `-p:TestServerUrl=http://<kompüterin IP-si>:5020`.
  IP ünvanına HTTP iOS-da icazəlidir; ilk qoşulmada iOS "Lokal şəbəkə" icazəsi soruşur.

## Yığmaq
Windows-da yalnız kompilyasiya yoxlaması:
```
dotnet build Mobile\DoctorEngineIOS -f net10.0-ios
```
iPhone-a quraşdırmaq / App Store üçün **Mac (Xcode)** və **Apple Developer hesabı** lazımdır:
- Visual Studio → Tools → iOS → *Pair to Mac*, sonra cihazı seçib ▶, və ya
- Mac-da: `dotnet publish -f net10.0-ios -c Release -p:ArchiveOnBuild=true -p:CodesignKey="Apple Distribution: ..." -p:CodesignProvision="..."` → `.ipa` (Transporter ilə App Store Connect-ə).

## iOS-a xas hissələr (`Platforms/iOS`)
- `AppDelegate.cs` — videolar səssiz rejimdə də səsli (AVAudioSession Playback), bildirişə toxunanda həmin video / rəylər açılır.
- `NotificationsRefresh.cs` — arxa planda yeni bildirişlərin yoxlanması (BGAppRefreshTask; vaxtını iOS özü seçir, ən tezi ~15 dəq).
  Ani bildiriş üçün APNs (Apple push) + server tərəfi lazımdır — hələ yoxdur.
- `CallWebUIDelegate.cs` — video / səsli zəng (WebRTC, WKWebView) kamera-mikrofon icazəsi.
- `Info.plist` — kamera, mikrofon, qalereya, lokal şəbəkə icazə mətnləri; `UIBackgroundModes: fetch`.
- `MauiProgram.cs` — sahələrin (Entry/Picker) iOS çərçivəsi götürülür; `Views/BottomNav.cs` — alt menyuda iOS bulanıq "şüşə" fonu.

## Dillər (az / en / ru / tr)
- Seçim: **Profil → Dil**. XAML: `Text="{l:Tr açar}"` (`xmlns:l="clr-namespace:DoctorEngineIOS.Localization"`), C#: `Lang.T("açar")`.
- Yeni mətn → `Localization/Strings.{Az,En,Ru,Tr}.cs` dördünə də (Android layihəsində də).
