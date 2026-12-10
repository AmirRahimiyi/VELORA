
<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// Redirect logged-in admin
if (!empty($_SESSION['admin_logged_in']) && !empty($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

// CSRF token
if (empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
}

$error = '';

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (
        empty($_SESSION['admin_csrf']) ||
        !hash_equals($_SESSION['admin_csrf'], $token)
    ) {
        $error = 'Session expired. Please refresh the page.';
    } elseif ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {

        try {

            $stmt = $pdo->prepare("
                SELECT id, username, password_hash
                FROM admin_users
                WHERE username = :username
                LIMIT 1
            ");

            $stmt->execute([
                'username' => $username
            ]);

            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                $admin &&
                password_verify($password, $admin['password_hash'])
            ) {

                session_regenerate_id(true);

                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = (int) $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];

                unset($_SESSION['admin_csrf']);

                header('Location: index.php');
                exit;

            } else {

                $error = 'Incorrect username or password.';

            }

        } catch (PDOException $exception) {

            $error = 'Database error. Please check your database connection.';

        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login | VELORA</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 20px;
            background: #171916;
            color: #171916;
            font-family: Arial, sans-serif;
        }

        .login-card {
            width: min(100%, 420px);
            padding: 40px;
            background: #f7f5ef;
        }

        .logo {
            text-align: center;
            font-family: Georgia, serif;
            font-size: 28px;
            letter-spacing: 6px;
        }

        h1 {
            margin-top: 35px;
            font-family: Georgia, serif;
            font-size: 32px;
            font-weight: 400;
        }

        .description {
            margin-top: 10px;
            color: #88877f;
            font-size: 13px;
            line-height: 1.6;
        }

        label {
            display: block;
            margin: 22px 0 8px;
            font-size: 12px;
        }

        input {
            width: 100%;
            padding: 14px;
            border: 1px solid #e5e1d8;
            background: #fff;
            outline: none;
            font-size: 14px;
        }

        input:focus {
            border-color: #a18a65;
        }

        button {
            width: 100%;
            margin-top: 28px;
            padding: 16px;
            border: 1px solid #171916;
            background: #171916;
            color: #fff;
            cursor: pointer;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
            transition: .3s ease;
        }

        button:hover {
            background: transparent;
            color: #171916;
        }

        .error {
            margin-top: 20px;
            padding: 12px;
            background: #fae9e7;
            color: #a32626;
            font-size: 12px;
            line-height: 1.6;
        }

        .success {
            margin-top: 20px;
            color: #356b45;
            font-size: 12px;
        }

    </style>

</head>

<body>

    <main class="login-card">

        <div class="logo">VELORA.</div>

        <h1>Welcome Back.</h1>

        <p class="description">
            Sign in to your administration panel.
        </p>

        <?php if (isset($_GET['created'])): ?>

            <div class="success">
                Administrator account created successfully.
            </div>

        <?php endif; ?>

        <?php if ($error !== ''): ?>

            <div class="error">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="login.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['admin_csrf'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <label for="username">Username</label>

            <input
                type="text"
                id="username"
                name="username"
                autocomplete="username"
                required
            >

            <label for="password">Password</label>

            <input
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
                required
            >

            <button type="submit">
                SIGN IN
            </button>

        </form>

    </main>

</body>
</html>
