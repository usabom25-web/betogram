<?php
namespace App;
use Illuminate\Database\Eloquent\Model;
use Session;

class Users extends Model
{
    protected $table = 'users';
    protected $fillable = ['user_name', 'name', 'email', 'password', 'age_group', 'gender', 'country_id', 'country_code', 'contact_no', 'currency', 'city', 'activation_code', 'random_code', 'status', 'creation_date', 'updation_date', 'user_type', 'roles_id', 'social_media_id', 'subscription_type', 'forgot_pass'];
    
    // Override the insert method to use Firebase
    public static function insert($data)
    {
        try {
            $firebaseDbUrl = env('FIREBASE_DATABASE_URL');
            if (!$firebaseDbUrl) {
                return false;
            }
            
            // Generate a unique ID
            $userId = md5($data['email']);
            $data['id'] = $userId;
            
            // Store in Firebase
            $url = $firebaseDbUrl . '/users/' . $userId . '.json';
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            $result = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            return $httpCode == 200;
            
        } catch (\Exception $e) {
            return false;
        }
    }
    
    // Override where method to search in Firebase
    public static function where($column, $value, $operator = null)
    {
        $query = new static;
        $query->whereConditions = [$column => $value];
        return $query;
    }
    
    protected $whereConditions = [];
    
    public function first()
    {
        try {
            $firebaseDbUrl = env('FIREBASE_DATABASE_URL');
            if (!$firebaseDbUrl || empty($this->whereConditions)) {
                return null;
            }
            
            $email = $this->whereConditions['email'] ?? null;
            if ($email) {
                $userId = md5($email);
                $url = $firebaseDbUrl . '/users/' . $userId . '.json';
                
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                $result = curl_exec($ch);
                curl_close($ch);
                
                $userData = json_decode($result, true);
                if ($userData) {
                    $user = new static();
                    foreach ($userData as $key => $value) {
                        $user->$key = $value;
                    }
                    return $user;
                }
            }
            return null;
            
        } catch (\Exception $e) {
            return null;
        }
    }
    
    public static function whereEmail($email)
    {
        return static::where('email', $email);
    }
    
    public static function find($id)
    {
        try {
            $firebaseDbUrl = env('FIREBASE_DATABASE_URL');
            if (!$firebaseDbUrl) {
                return null;
            }
            
            // If $id is numeric, it might be from Session, find by email
            $url = $firebaseDbUrl . '/users.json';
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            $result = curl_exec($ch);
            curl_close($ch);
            
            $users = json_decode($result, true);
            if ($users) {
                foreach ($users as $userData) {
                    if (isset($userData['id']) && $userData['id'] == $id) {
                        $user = new static();
                        foreach ($userData as $key => $value) {
                            $user->$key = $value;
                        }
                        return $user;
                    }
                }
            }
            return null;
            
        } catch (\Exception $e) {
            return null;
        }
    }
    
    public static function whereId($id)
    {
        return static::find($id);
    }
    
    public function update($data)
    {
        try {
            $firebaseDbUrl = env('FIREBASE_DATABASE_URL');
            $email = $this->email ?? Session::get('user_email');
            if (!$firebaseDbUrl || !$email) {
                return false;
            }
            
            $userId = md5($email);
            $url = $firebaseDbUrl . '/users/' . $userId . '.json';
            
            // Get existing data
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $existing = curl_exec($ch);
            curl_close($ch);
            
            $userData = json_decode($existing, true);
            if ($userData) {
                $userData = array_merge($userData, $data);
            } else {
                $userData = $data;
            }
            
            // Update in Firebase
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($userData));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            $result = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            return $httpCode == 200;
            
        } catch (\Exception $e) {
            return false;
        }
    }
    
    public function __get($key)
    {
        return $this->$key ?? null;
    }
    
    public function __set($key, $value)
    {
        $this->$key = $value;
    }
}
?>