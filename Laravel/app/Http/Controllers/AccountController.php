<?php
namespace App\Http\Controllers;

use App\Support\Identity as Id;
use App\Support\L;
use App\Support\Me;
use App\Support\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Port of AccountController (ASP.NET Identity data, same hashes). Form field names keep the ASP.NET prefixes (Info.X → Info_X). */
class AccountController extends Controller
{
    private const MAX_AVATAR = 5 * 1024 * 1024;
    private const USERNAME_RE = '/^[a-zA-Z0-9._-]+$/';

    private static function emailOk(?string $e): bool { return (bool)filter_var(trim((string)$e), FILTER_VALIDATE_EMAIL); }

    private function back_(array $errors) { return $this->invalid($errors); }

    // ================= REGISTER =================

    public function register(Request $r)
    {
        if ($r->isMethod('get')) return view('account.register');
        $in = fn ($k) => trim((string)$r->input($k));
        $e = [];
        $full = $in('FullName'); $user = $in('UserName'); $email = $in('Email');
        $pw = (string)$r->input('Password'); $pw2 = (string)$r->input('ConfirmPassword');
        if ($full === '') $e['FullName'] = L::t('Ad və soyadı daxil edin');
        elseif (mb_strlen($full) > 100) $e['FullName'] = L::t('Ad Soyad maksimum 100 simvol ola bilər');
        if ($user === '') $e['UserName'] = L::t('İstifadəçi adını daxil edin');
        elseif (mb_strlen($user) < 3 || mb_strlen($user) > 30) $e['UserName'] = L::t('İstifadəçi adı 3–30 simvol olmalıdır');
        elseif (!preg_match(self::USERNAME_RE, $user)) $e['UserName'] = L::t('Yalnız latın hərfləri, rəqəm və . _ - istifadə edin');
        if ($email === '') $e['Email'] = L::t('Email ünvanını daxil edin');
        elseif (!self::emailOk($email)) $e['Email'] = L::t('Email düzgün formatda deyil');
        if ($pw === '') $e['Password'] = L::t('Şifrəni daxil edin');
        elseif (mb_strlen($pw) < 6 || mb_strlen($pw) > 100) $e['Password'] = L::t('Şifrə minimum 6 simvol olmalıdır');
        if ($pw2 === '') $e['ConfirmPassword'] = L::t('Şifrəni təkrar daxil edin');
        elseif ($pw2 !== $pw) $e['ConfirmPassword'] = L::t('Şifrələr eyni deyil');
        if ($e) return $this->back_($e);

        // UserManager.CreateAsync: unique name / e-mail + password rules
        $summary = [];
        if (Id::findByName($user)) $summary[] = L::t("'{0}' istifadəçi adı artıq mövcuddur.", $user);
        if (Id::findByEmail($email)) $summary[] = L::t("'{0}' email ünvanı artıq istifadə olunur.", $email);
        $summary = array_merge($summary, Id::passwordErrors($pw));
        if ($summary) return $this->back_(['_' => $summary]);

        $id = Id::create(['FullName' => $full, 'UserName' => $user, 'Email' => $email], $pw);
        Id::addToRole($id, 'Member');
        $u = Id::findById($id);
        $url = url('/Account/ConfirmEmail') . '?' . http_build_query(['userId' => $id, 'token' => Id::makeToken($u, 'confirm')]);
        $html = '<h3>' . e(L::t('Xoş Gəlmisiniz {0}', $full)) . '</h3><p>' . e(L::t('Emailinizi təsdiqləyin:')) . '</p><a href="' . e($url) . '">' . e(L::t('Təsdiqlə')) . '</a>';
        $resp = redirect('/Account/VerifyEmail');
        if (!send_mail($email, L::t('Email təsdiqi'), $html))
            $resp->with('ToastError', L::t('Hesab yaradıldı, amma təsdiq məktubu göndərilmədi. Bir azdan «Şifrəni unutmusunuz» ilə yenidən cəhd edin və ya bizimlə əlaqə saxlayın.'));
        return $resp;
    }

    public function confirmEmail(Request $r)
    {
        $uid = $r->query('userId'); $token = $r->query('token');
        if (!$uid || !$token) abort(400);
        $u = Id::findById($uid) ?? abort(404);
        if (!Id::checkToken($u, 'confirm', $token)) abort(400);
        DB::table('AspNetUsers')->where('Id', $u->Id)->update(['EmailConfirmed' => 1]);
        return redirect('/Account/Login');
    }

    public function verifyEmail() { return view('account.verify-email'); }

    // ================= LOGIN / LOGOUT =================

    public function login(Request $r)
    {
        if ($r->isMethod('get')) return view('account.login');
        $login = trim((string)$r->input('EmailOrUsername'));
        $pw = (string)$r->input('Password');
        $e = [];
        if ($login === '') $e['EmailOrUsername'] = L::t('Email və ya istifadəçi adını daxil edin');
        if ($pw === '') $e['Password'] = L::t('Şifrəni daxil edin');
        if ($e) return $this->back_($e);

        $invalid = L::t('İstifadəçi adı/email və ya şifrə yanlışdır');
        $u = Id::findByEmail($login) ?? Id::findByName($login);
        if (!$u) return $this->back_(['_' => $invalid]);
        if (Id::isLockedOut($u)) return $this->back_(['_' => L::t('Çox sayda uğursuz cəhd. Hesab müvəqqəti bloklanıb, bir neçə dəqiqə sonra yenidən cəhd edin.')]);
        if (!Id::verify($pw, $u->PasswordHash)) {
            Id::failed($u);
            $u = Id::findById($u->Id);
            if (Id::isLockedOut($u)) return $this->back_(['_' => L::t('Çox sayda uğursuz cəhd. Hesab müvəqqəti bloklanıb, bir neçə dəqiqə sonra yenidən cəhd edin.')]);
            return $this->back_(['_' => $invalid]);
        }
        if (!$u->EmailConfirmed) return $this->back_(['_' => L::t('Email təsdiqlənməyib. Zəhmət olmasa emailinizi yoxlayın.')]);
        Id::succeeded($u);
        // old Identity v2 hash → re-hash as v3
        if (str_starts_with(base64_decode((string)$u->PasswordHash), "\x00")) Id::setPassword($u->Id, $pw);
        $r->session()->regenerate();
        Me::login(Id::findById($u->Id), $this->bool($r->input('RememberMe')));
        $ret = $r->query('returnUrl', $r->query('ReturnUrl'));
        return redirect(SiteController::isLocalUrl($ret) ? $ret : '/');
    }

    public function logout(Request $r)
    {
        Me::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect('/');
    }

    // ================= PASSWORD =================

    public function forgotPassword(Request $r)
    {
        if ($r->isMethod('get')) return view('account.forgot-password');
        $email = trim((string)$r->input('Email'));
        if ($email === '') return $this->back_(['Email' => L::t('Email mütləqdir')]);
        if (!self::emailOk($email)) return $this->back_(['Email' => L::t('Email düzgün formatda deyil')]);
        if ($u = Id::findByEmail($email)) {
            $url = url('/Account/ResetPassword') . '?' . http_build_query(['email' => $u->Email, 'token' => Id::makeToken($u, 'reset')]);
            $html = '<h3>' . e(L::t('Şifrəni yenilə')) . '</h3><p>' . e(L::t('Yeni şifrə təyin etmək üçün aşağıdakı linkə klik edin:')) . '</p><a href="' . e($url) . '">' . e(L::t('Şifrəni dəyiş')) . '</a>';
            if (!send_mail($u->Email, L::t('Şifrənin yenilənməsi'), $html))
                return $this->back_(['_' => L::t('Məktub göndərilmədi — email xidməti müvəqqəti işləmir. Bir azdan yenidən cəhd edin.')]);
        }
        return redirect('/Account/Login')->with('SuccessMessage', L::t('Şifrə yeniləmə linki emailinizə göndərildi.'));
    }

    public function resetPassword(Request $r)
    {
        if ($r->isMethod('get')) {
            if (!$r->query('email') || !$r->query('token')) abort(400);
            return view('account.reset-password', ['email' => $r->query('email'), 'token' => $r->query('token')]);
        }
        $email = trim((string)$r->input('Email')); $token = (string)$r->input('Token');
        $pw = (string)$r->input('Password'); $pw2 = (string)$r->input('ConfirmPassword');
        $e = [];
        if ($email === '') $e['Email'] = L::t('Email tələb olunur');
        elseif (!self::emailOk($email)) $e['Email'] = L::t('Email düzgün formatda deyil');
        if ($pw === '') $e['Password'] = L::t('Yeni şifrə mütləqdir');
        elseif (mb_strlen($pw) < 6) $e['Password'] = L::t('Şifrə minimum 6 simvol olmalıdır');
        if ($pw2 === '') $e['ConfirmPassword'] = L::t('Şifrə təkrarı mütləqdir');
        elseif ($pw2 !== $pw) $e['ConfirmPassword'] = L::t('Şifrələr eyni deyil');
        if ($e) return $this->back_($e);
        $u = Id::findByEmail($email);
        if (!$u) return redirect('/Account/Login');
        $errs = [];
        if (!Id::checkToken($u, 'reset', $token)) $errs[] = L::t('Etibarsız token.');
        $errs = array_merge($errs, Id::passwordErrors($pw));
        if ($errs) return $this->back_(['_' => $errs]);
        Id::setPassword($u->Id, $pw);
        DB::table('AspNetUsers')->where('Id', $u->Id)->update(['AccessFailedCount' => 0, 'LockoutEnd' => null]);
        $r->session()->regenerate();
        Me::login(Id::findById($u->Id), false);
        return redirect('/');
    }

    // ================= PROFILE =================

    public function profile() { return view('account.profile', ['u' => Me::user()]); }

    public function updateProfile(Request $r)
    {
        $u = Me::user();
        $full = trim((string)$r->input('Info_FullName'));
        $new = trim((string)$r->input('Info_UserName'));
        $e = [];
        if ($full === '') $e['Info_FullName'] = L::t('Ad və soyadı daxil edin');
        elseif (mb_strlen($full) > 100) $e['Info_FullName'] = L::t('Ad Soyad maksimum 100 simvol ola bilər');
        if ($new === '') $e['Info_UserName'] = L::t('İstifadəçi adını daxil edin');
        elseif (mb_strlen($new) < 3 || mb_strlen($new) > 30) $e['Info_UserName'] = L::t('İstifadəçi adı 3–30 simvol olmalıdır');
        elseif (!preg_match(self::USERNAME_RE, $new)) $e['Info_UserName'] = L::t('Yalnız latın hərfləri, rəqəm və . _ - istifadə edin');
        if ($e) return $this->invalid($e, '/Account/Profile');
        $old = (string)$u->UserName;
        if ($new !== $old) {
            $other = Id::findByName($new);
            if ($other && $other->Id !== $u->Id) return $this->invalid(['Info_UserName' => L::t("'{0}' istifadəçi adı artıq mövcuddur.", $new)], '/Account/Profile');
            DB::transaction(function () use ($u, $old, $new, $full) {
                DB::table('AspNetUsers')->where('Id', $u->Id)->update(['FullName' => $full, 'UserName' => $new, 'NormalizedUserName' => Id::norm($new)]);
                // chat data is keyed by user name — old messages must not get lost
                DB::table('ChatMessages')->where('UserName', $old)->update(['UserName' => $new]);
                DB::table('ChatMessages')->where('ConversationUserName', $old)->update(['ConversationUserName' => $new]);
                DB::table('ChatConversations')->where('UserName', $old)->update(['UserName' => $new]);
                DB::table('ChatReactions')->where('UserName', $old)->update(['UserName' => $new]);
            });
            Id::newStamp($u->Id);
        } else {
            DB::table('AspNetUsers')->where('Id', $u->Id)->update(['FullName' => $full]);
        }
        Me::refresh();
        return redirect('/Account/Profile')->with('ProfileSuccess', L::t('Profil məlumatlarınız yeniləndi.'));
    }

    public function changeEmail(Request $r)
    {
        $u = Me::user();
        $new = trim((string)$r->input('Email_NewEmail'));
        $pw = (string)$r->input('Email_CurrentPassword');
        $e = [];
        if ($new === '') $e['Email_NewEmail'] = L::t('Yeni email ünvanını daxil edin');
        elseif (!self::emailOk($new)) $e['Email_NewEmail'] = L::t('Email düzgün formatda deyil');
        if ($pw === '') $e['Email_CurrentPassword'] = L::t('Hazırkı şifrəni daxil edin');
        if (!$e && !Id::verify($pw, $u->PasswordHash)) $e['Email_CurrentPassword'] = L::t('Şifrə yanlışdır');
        if (!$e && strcasecmp((string)$u->Email, $new) === 0) $e['Email_NewEmail'] = L::t('Bu, hazırkı email ünvanınızdır');
        if (!$e && ($x = Id::findByEmail($new)) && $x->Id !== $u->Id) $e['Email_NewEmail'] = L::t('Bu email artıq başqa hesabda istifadə olunur');
        if ($e) return $this->invalid($e, '/Account/Profile#email');

        $url = url('/Account/ConfirmEmailChange') . '?' . http_build_query(['userId' => $u->Id, 'email' => $new, 'token' => Id::makeToken($u, 'email', mb_strtolower($new))]);
        $html = '<h3>' . e(L::t('Salam {0}', $u->FullName ?: $u->UserName)) . '</h3>'
            . '<p>' . L::t('Hesabınızın email ünvanını {0} olaraq dəyişmək üçün aşağıdakı linkə klik edin:', '<strong>' . e($new) . '</strong>') . '</p>'
            . '<a href="' . e($url) . '">' . e(L::t('Yeni emaili təsdiqlə')) . '</a><p>' . e(L::t('Bu sorğunu siz göndərməmisinizsə, bu məktubu nəzərə almayın.')) . '</p>';
        if (!send_mail($new, L::t('Email dəyişikliyinin təsdiqi'), $html))
            return redirect('/Account/Profile#email')->with('ProfileError', L::t('Təsdiq məktubu göndərilmədi — email xidməti müvəqqəti işləmir. Bir azdan yenidən cəhd edin.'));
        return redirect('/Account/Profile#email')->with('ProfileSuccess', L::t('Təsdiq linki {0} ünvanına göndərildi. Email linkə klik etdikdən sonra dəyişəcək.', $new));
    }

    public function confirmEmailChange(Request $r)
    {
        $uid = $r->query('userId'); $email = trim((string)$r->query('email')); $token = $r->query('token');
        if (!$uid || $email === '' || !$token) abort(400);
        $u = Id::findById($uid) ?? abort(404);
        $taken = ($x = Id::findByEmail($email)) && $x->Id !== $u->Id;
        if ($taken || !Id::checkToken($u, 'email', $token, mb_strtolower($email)))
            return redirect('/Account/Profile#email')->with('ProfileError', L::t('Təsdiq linki etibarsızdır və ya vaxtı keçib. Yenidən cəhd edin.'));
        $old = $u->Email;
        DB::table('AspNetUsers')->where('Id', $u->Id)->update(['Email' => $email, 'NormalizedEmail' => Id::norm($email), 'EmailConfirmed' => 1]);
        Id::newStamp($u->Id);
        if ($old) {
            send_mail($old, L::t('Email ünvanınız dəyişdirildi'), '<h3>' . e(L::t('Email ünvanınız dəyişdirildi')) . '</h3><p>'
                . L::t('Hesabınızın email ünvanı {0} olaraq dəyişdirildi.', '<strong>' . e($email) . '</strong>') . '</p><p>'
                . e(L::t('Bu dəyişikliyi siz etməmisinizsə, dərhal bizimlə əlaqə saxlayın.')) . '</p>');
        }
        if (Me::id() === $u->Id) {
            Me::refresh();
            return redirect('/Account/Profile#email')->with('ProfileSuccess', L::t('Email ünvanınız uğurla dəyişdirildi.'));
        }
        return redirect('/Account/Login')->with('SuccessMessage', L::t('Email ünvanınız dəyişdirildi. Yeni email ilə daxil ola bilərsiniz.'));
    }

    public function changePassword(Request $r)
    {
        $u = Me::user();
        $cur = (string)$r->input('Password_CurrentPassword');
        $new = (string)$r->input('Password_NewPassword');
        $conf = (string)$r->input('Password_ConfirmPassword');
        $e = [];
        if ($cur === '') $e['Password_CurrentPassword'] = L::t('Hazırkı şifrəni daxil edin');
        if ($new === '') $e['Password_NewPassword'] = L::t('Yeni şifrəni daxil edin');
        elseif (mb_strlen($new) < 6 || mb_strlen($new) > 100) $e['Password_NewPassword'] = L::t('Şifrə minimum 6 simvol olmalıdır');
        if ($conf === '') $e['Password_ConfirmPassword'] = L::t('Şifrəni təkrar daxil edin');
        elseif ($conf !== $new) $e['Password_ConfirmPassword'] = L::t('Şifrələr eyni deyil');
        if (!$e && !Id::verify($cur, $u->PasswordHash)) $e['Password_CurrentPassword'] = L::t('Yanlış şifrə.');
        if (!$e && ($pe = Id::passwordErrors($new))) $e['Password_NewPassword'] = $pe;
        if ($e) return $this->invalid($e, '/Account/Profile#password');
        Id::setPassword($u->Id, $new);
        Me::refresh();
        return redirect('/Account/Profile#password')->with('ProfileSuccess', L::t('Şifrəniz uğurla dəyişdirildi.'));
    }

    public function uploadAvatar(Request $r)
    {
        $u = Me::user();
        $f = $r->file('photo');
        if (!$f) return redirect('/Account/Profile')->with('ProfileError', L::t('Şəkil seçin.'));
        if ($err = Upload::error($f, Upload::IMAGE, self::MAX_AVATAR)) return redirect('/Account/Profile')->with('ProfileError', $err);
        $name = Upload::save($f, 'avatars');
        DB::table('AspNetUsers')->where('Id', $u->Id)->update(['ProfileImage' => $name]);
        if ($u->ProfileImage) Upload::delete('avatars', $u->ProfileImage);
        Me::refresh();
        return redirect('/Account/Profile')->with('ProfileSuccess', L::t('Profil şəkliniz yeniləndi.'));
    }

    public function removeAvatar()
    {
        $u = Me::user();
        if ($u->ProfileImage) {
            DB::table('AspNetUsers')->where('Id', $u->Id)->update(['ProfileImage' => null]);
            Upload::delete('avatars', $u->ProfileImage);
            Me::refresh();
            return redirect('/Account/Profile')->with('ProfileSuccess', L::t('Profil şəkli silindi.'));
        }
        return redirect('/Account/Profile');
    }
}
