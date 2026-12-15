<?php
namespace App\Models;

use App\Core\Database;
use DateTimeImmutable;
use DateTimeZone;

class PasswordReset extends Model
{
    public function requestCode(int $userId): ?string
    {
        $db=Database::connection();
        $db->beginTransaction();
        try {
            $select=$db->prepare('SELECT requested_at FROM password_reset_otps WHERE user_id=? FOR UPDATE');
            $select->execute([$userId]);
            $existing=$select->fetch();
            if($existing&&strtotime($existing['requested_at'].' UTC')>time()-60) {
                $db->commit();
                return null;
            }
            $code=str_pad((string)random_int(0,999999),6,'0',STR_PAD_LEFT);
            $hash=password_hash($code,PASSWORD_DEFAULT);
            $expires=(new DateTimeImmutable('+10 minutes',new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
            if($existing) {
                $save=$db->prepare('UPDATE password_reset_otps SET otp_hash=?,expires_at=?,attempts=0,requested_at=UTC_TIMESTAMP(),consumed_at=NULL WHERE user_id=?');
                $save->execute([$hash,$expires,$userId]);
            } else {
                $save=$db->prepare('INSERT INTO password_reset_otps(user_id,otp_hash,expires_at,attempts,requested_at) VALUES(?,?,?,0,UTC_TIMESTAMP())');
                $save->execute([$userId,$hash,$expires]);
            }
            $db->commit();
            return $code;
        } catch(\Throwable $error) {
            if($db->inTransaction()) $db->rollBack();
            throw $error;
        }
    }

    public function verifyCode(int $userId,string $code): bool
    {
        $db=Database::connection();
        $db->beginTransaction();
        try {
            $select=$db->prepare('SELECT reset_id,otp_hash,expires_at,attempts,consumed_at FROM password_reset_otps WHERE user_id=? FOR UPDATE');
            $select->execute([$userId]);
            $reset=$select->fetch();
            if(!$reset||$reset['consumed_at']!==null||strtotime($reset['expires_at'].' UTC')<=time()||(int)$reset['attempts']>=5) {
                $db->commit();
                return false;
            }
            if(!password_verify($code,$reset['otp_hash'])) {
                $db->prepare('UPDATE password_reset_otps SET attempts=attempts+1 WHERE reset_id=?')->execute([$reset['reset_id']]);
                $db->commit();
                return false;
            }
            $db->prepare('UPDATE password_reset_otps SET consumed_at=UTC_TIMESTAMP() WHERE reset_id=?')->execute([$reset['reset_id']]);
            $db->commit();
            return true;
        } catch(\Throwable $error) {
            if($db->inTransaction()) $db->rollBack();
            throw $error;
        }
    }

    public function resetPassword(int $userId,string $passwordHash): bool
    {
        $db=Database::connection();
        $db->beginTransaction();
        try {
            $select=$db->prepare('SELECT reset_id FROM password_reset_otps WHERE user_id=? AND consumed_at IS NOT NULL AND expires_at>UTC_TIMESTAMP() FOR UPDATE');
            $select->execute([$userId]);
            $reset=$select->fetch();
            if(!$reset) {
                $db->commit();
                return false;
            }
            $update=$db->prepare("UPDATE users SET password_hash=? WHERE user_id=? AND account_status='ACTIVE'");
            $update->execute([$passwordHash,$userId]);
            if($update->rowCount()===0) {
                $db->commit();
                return false;
            }
            $db->prepare('DELETE FROM api_tokens WHERE user_id=?')->execute([$userId]);
            $db->prepare('DELETE FROM password_reset_otps WHERE reset_id=?')->execute([$reset['reset_id']]);
            $db->commit();
            return true;
        } catch(\Throwable $error) {
            if($db->inTransaction()) $db->rollBack();
            throw $error;
        }
    }
}
