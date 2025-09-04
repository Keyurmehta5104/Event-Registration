<?php
// ✅ Always start session before any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$chatbase_secret = '6xjytrbihldm73176xcftsi7wlv40z6w';
$user_id = $_SESSION['user_id'] ?? null;
$chatbase_hash = $user_id ? hash_hmac('sha256', $user_id, $chatbase_secret) : null;
?>

<!-- ✅ Sticky Footer HTML -->
<div class="footer">
    <p>&copy; <?php echo date("Y"); ?> EventManagement. All rights reserved.</p>
</div>

<style>
    .footer {
        text-align: center;
        padding: 10px;
        background-color: #333;
        color: #fff;
        position: fixed;
        bottom: 0;
        width: 100%;
        left: 0;
        z-index: 1000;
    }

    /* Optional: prevent footer from overlapping content */
    .main-content {
        padding-bottom: 60px; /* adjust as needed */
    }
</style>

<!-- ✅ Chatbase Integration -->
<script>
(function(){
    var chatbaseConfig = {
        chatbotId: "m5_B0xUQoGy2bdg7AFwFG",
        color: "#ffb6c1"
    };

    <?php if ($user_id && $chatbase_hash): ?>
    chatbaseConfig.identity = {
        userId: "<?php echo $user_id; ?>",
        signature: "<?php echo $chatbase_hash; ?>"
    };
    <?php endif; ?>

    window.chatbaseConfig = chatbaseConfig;

    if (!window.chatbase || window.chatbase("getState") !== "initialized") {
        window.chatbase = (...arguments) => {
            if (!window.chatbase.q) window.chatbase.q = [];
            window.chatbase.q.push(arguments);
        };

        window.chatbase = new Proxy(window.chatbase, {
            get(target, prop) {
                if (prop === "q") return target.q;
                return (...args) => target(prop, ...args);
            }
        });
    }

    const onLoad = function () {
        const script = document.createElement("script");
        script.src = "https://www.chatbase.co/embed.min.js";
        script.id = "m5_B0xUQoGy2bdg7AFwFG";
        script.domain = "www.chatbase.co";
        document.body.appendChild(script);
    };

    if (document.readyState === "complete") {
        onLoad();
    } else {
        window.addEventListener("load", onLoad);
    }
})();
</script>
