<?php
require_once '../config.php';

class Login extends DBConnection {

    private $settings;

    public function __construct(){
        global $_settings;
        $this->settings = $_settings;

        parent::__construct();

        ini_set('display_errors', 1);
        error_reporting(E_ALL);
    }

    public function __destruct(){
        parent::__destruct();
    }

    public function index(){
        echo "<h1>Access Denied</h1> <a href='".base_url."'>Go Back.</a>";
    }

    public function login(){

        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        if($username == '' || $password == ''){
            return json_encode([
                'status' => 'failed',
                'msg' => 'Username and Password required'
            ]);
        }

        $password = md5($password);

        $stmt = $this->conn->prepare("
            SELECT * FROM users 
            WHERE username = ? AND password = ?
        ");

        $stmt->bind_param('ss', $username, $password);
        $stmt->execute();

        $result = $stmt->get_result();

        if($result && $result->num_rows > 0){

            $user = $result->fetch_assoc();

            foreach($user as $k => $v){
                if($k != 'password'){
                    $this->settings->set_userdata($k, $v);
                }
            }

            $this->settings->set_userdata('login_type', 1);

            return json_encode([
                'status' => 'success'
            ]);

        } else {
            return json_encode([
                'status' => 'incorrect',
                'msg' => 'Invalid username or password'
            ]);
        }
    }

    public function logout(){
        $this->settings->sess_des();
        redirect('admin/login.php');
    }

    public function login_agent(){

        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        if($email == '' || $password == ''){
            return json_encode([
                'status' => 'failed',
                'msg' => 'Email and Password required'
            ]);
        }

        $password = md5($password);

        $stmt = $this->conn->prepare("
            SELECT * FROM agent_list 
            WHERE email = ? 
            AND password = ? 
            AND delete_flag = 0
        ");

        $stmt->bind_param('ss', $email, $password);
        $stmt->execute();

        $result = $stmt->get_result();

        $resp = [];

        if($result && $result->num_rows > 0){

            $res = $result->fetch_assoc();

            if($res['status'] == 1){

                foreach($res as $k => $v){
                    $this->settings->set_userdata($k, $v);
                }

                $this->settings->set_userdata('login_type', 2);

                $resp['status'] = 'success';

            } else {
                $resp['status'] = 'failed';
                $resp['msg'] = 'Your account is blocked';
            }

        } else {
            $resp['status'] = 'failed';
            $resp['msg'] = 'Incorrect email or password';
        }

        return json_encode($resp);
    }

    public function logout_agent(){
        $this->settings->sess_des();
        redirect('agent');
    }
}

$action = $_GET['f'] ?? 'none';
$action = strtolower($action);

$auth = new Login();

switch ($action) {

    case 'login':
        echo $auth->login();
        break;

    case 'logout':
        echo $auth->logout();
        break;

    case 'login_agent':
        echo $auth->login_agent();
        break;

    case 'logout_agent':
        echo $auth->logout_agent();
        break;

    default:
        echo $auth->index();
        break;
}