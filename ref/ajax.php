<?php

include '../root/config.php';
if (!isset($_POST['action'])) {
    echo '';
    exit;
}
if ($_POST['action'] == 'login') {
    $loginUname = addslashes($_POST['loginUname']);
    $loginPassword = md5($_POST['loginPassword']);
    $data = "not found";

    // ===== User Login (username OR email) =====
    $qry = "SELECT * FROM " . DB_PREFIX . "user WHERE username='" . $loginUname . "' OR email='" . $loginUname . "'";
    $row = $ai_db->aiGetQuery($qry);
    if (count($row)) {
        foreach ($row as $user) {
            if ($loginPassword == $user['password']) {
                if ($user['status'] == 'active') {
                    $_SESSION['aid'] = $user['id'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['user_role'] = $user['role'] ?? '';
                    $_SESSION['user_type'] = 'user';
                    $_SESSION['user_role_id'] = '';
                    $_SESSION['user_role_is_super'] = 0;

                    // try to map role name/slug to role id
                    $roleName = addslashes($_SESSION['user_role']);
                    if (!empty($roleName)) {
                        $roleRow = $ai_db->aiGetQueryObj("SELECT id, is_super FROM " . DB_PREFIX . "roles WHERE name='" . $roleName . "' OR slug='" . $roleName . "' LIMIT 1");
                        if (!empty($roleRow)) {
                            $_SESSION['user_role_id'] = $roleRow[0]->id;
                            $_SESSION['user_role_is_super'] = $roleRow[0]->is_super ?? 0;
                        }
                    }
                    $data = "success";
                } else {
                    $data = "not active";
                }
                break;
            }
        }
        if ($data == "success" || $data == "not active") {
            echo $data;
            exit;
        }
    }

    // ===== Admin Login (username OR email) =====
    $qry = "SELECT * FROM " . DB_PREFIX . "admin WHERE username='" . $loginUname . "' OR email='" . $loginUname . "'";
    $row = $ai_db->aiGetQuery($qry);
    if (count($row)) {
        foreach ($row as $user) {
            if ($loginPassword == $user['password']) {
                if ($user['is_active'] == '1') {
                    $_SESSION['aid'] = $user['id'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['user_type'] = 'admin';
                    unset($_SESSION['user_role'], $_SESSION['user_role_id'], $_SESSION['user_role_is_super']);
                    $data = "success";
                } else {
                    $data = "not active";
                }
                break;
            }
        }
    }

    echo $data;
}
if ($_POST['action'] == 'check-password') {
    $OldPassword = md5($_POST['old_pass']);
    $qry = "SELECT * FROM " . DB_PREFIX . "admin WHERE password='" . $OldPassword . "' AND id=" . $_SESSION['aid'];
    $result = $ai_db->aiGetQueryObj($qry);
    if (empty($result)) {
        echo 'fail';
    } else {
        echo 'success';
    }
}
