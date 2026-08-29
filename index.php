<?php
// LAN Pulse Chat - XAMPP / PHP Edition
$serverIp = $_SERVER['SERVER_ADDR'] ?? '127.0.0.1';
if ($serverIp === '::1' || $serverIp === '127.0.0.1') {
    $serverIp = gethostbyname(gethostname());
}
$serverPort = $_SERVER['SERVER_PORT'] ?? '80';
$portSuffix = ($serverPort === '80' || $serverPort === '443') ? '' : ':' . $serverPort;
$appPath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
$lanBaseUrl = "http://" . $serverIp . $portSuffix . $appPath;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
  <title>LAN Pulse Chat (XAMPP Edition)</title>
  <!-- Google Fonts & Tailwind CSS CDN -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- Lucide Icons -->
  <script src="https://unpkg.com/lucide@latest"></script>
  <!-- QRCode.js -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <link rel="stylesheet" href="css/style.css" />
</head>
<body class="bg-slate-950 text-slate-100 font-sans antialiased overflow-hidden h-screen w-screen selection:bg-indigo-500 selection:text-white">

  <!-- ================= BACKGROUND GLOW ================= -->
  <div class="fixed inset-0 pointer-events-none z-0 overflow-hidden">
    <div class="absolute -top-40 -left-40 w-96 h-96 bg-indigo-600/15 rounded-full blur-3xl"></div>
    <div class="absolute top-1/2 -right-40 w-96 h-96 bg-purple-600/15 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-40 left-1/3 w-96 h-96 bg-cyan-600/15 rounded-full blur-3xl"></div>
  </div>

  <!-- Server LAN config meta for JS -->
  <script>
    window.LAN_CONFIG = {
      serverIp: "<?php echo htmlspecialchars($serverIp); ?>",
      baseUrl: "<?php echo htmlspecialchars($lanBaseUrl); ?>"
    };
  </script>

  <!-- ================= APP CONTAINER ================= -->
  <div id="app" class="relative z-10 flex flex-col h-full w-full max-w-7xl mx-auto md:p-4 transition-all duration-300">

    <!-- ================= LOGIN / ENTRY OVERLAY ================= -->
    <div id="login-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-md">
      <div class="w-full max-w-md bg-slate-900/90 border border-slate-800/80 rounded-2xl p-6 sm:p-8 shadow-2xl shadow-indigo-950/50 backdrop-blur-xl relative max-h-[95vh] overflow-y-auto custom-scrollbar">
        
        <!-- Header -->
        <div class="text-center mb-5">
          <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-gradient-to-tr from-indigo-600 to-purple-500 text-white shadow-lg shadow-indigo-500/30 mb-3">
            <i data-lucide="radio" class="w-7 h-7 animate-pulse"></i>
          </div>
          <h1 class="text-2xl font-bold tracking-tight text-white">LAN Pulse Chat</h1>
          <p class="text-xs text-slate-400 mt-1">XAMPP / PHP Local Network Edition</p>
          
          <div class="mt-3 inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-800/80 border border-slate-700/50 text-[11px] text-indigo-300 font-mono">
            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
            <span>LAN URL: <span><?php echo htmlspecialchars($lanBaseUrl); ?></span></span>
          </div>
        </div>

        <!-- Login Form -->
        <form id="join-form" class="space-y-4" onsubmit="event.preventDefault(); joinChat();">
          
          <!-- Username Input -->
          <div>
            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Your Username</label>
            <div class="relative">
              <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                <i data-lucide="user" class="w-4 h-4"></i>
              </div>
              <input 
                type="text" 
                id="input-username" 
                required 
                maxlength="25"
                placeholder="e.g. Alex, Maya, Office-PC..." 
                class="w-full pl-10 pr-12 py-2.5 bg-slate-800/70 border border-slate-700 rounded-xl text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all"
              />
              <button 
                type="button" 
                title="Generate Random Nickname"
                onclick="generateRandomName()"
                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-indigo-400 transition-colors">
                <i data-lucide="shuffle" class="w-4 h-4"></i>
              </button>
            </div>
          </div>

          <!-- Avatar Color Selection -->
          <div>
            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Avatar Color</label>
            <div class="flex items-center justify-between gap-2" id="color-picker-container">
              <!-- Colors injected by JS -->
            </div>
          </div>

          <!-- Chat Passcode / Room Code -->
          <div>
            <div class="flex items-center justify-between mb-1.5">
              <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider">Chat Passcode / Room</label>
              <button 
                type="button" 
                onclick="generateRandomPasscode()" 
                class="text-[11px] text-indigo-400 hover:text-indigo-300 transition-colors font-medium">
                + New Random Code
              </button>
            </div>
            <div class="relative">
              <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                <i data-lucide="key" class="w-4 h-4"></i>
              </div>
              <input 
                type="text" 
                id="input-passcode" 
                required 
                maxlength="30"
                placeholder="Enter shared passcode (e.g. 1234, team)" 
                class="w-full pl-10 pr-10 py-2.5 bg-slate-800/70 border border-slate-700 rounded-xl text-sm font-mono text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all"
              />
              <button 
                type="button" 
                id="btn-toggle-pass-visibility"
                onclick="togglePasscodeVisibility()" 
                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-white transition-colors">
                <i data-lucide="eye" id="pass-eye-icon" class="w-4 h-4"></i>
              </button>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Users with the <strong>same passcode</strong> enter the same private room.</p>
          </div>

          <!-- Remember me -->
          <div class="flex items-center gap-2 pt-1">
            <input type="checkbox" id="remember-me" checked class="w-4 h-4 rounded bg-slate-800 border-slate-700 text-indigo-600 focus:ring-indigo-500" />
            <label for="remember-me" class="text-xs text-slate-300 select-none cursor-pointer">Remember credentials on this browser</label>
          </div>

          <!-- Error Alert -->
          <div id="login-error" class="hidden text-xs text-rose-400 bg-rose-950/50 border border-rose-800/50 rounded-lg p-2.5 flex items-center gap-2">
            <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
            <span id="login-error-text"></span>
          </div>

          <!-- Submit Button -->
          <button 
            type="submit" 
            class="w-full py-3 px-4 bg-gradient-to-r from-indigo-600 via-indigo-500 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white font-semibold rounded-xl shadow-lg shadow-indigo-600/30 hover:shadow-indigo-600/50 active:scale-[0.99] transition-all flex items-center justify-center gap-2">
            <span>Enter Chat Room</span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
          </button>
        </form>

        <!-- LAN QR Helper Button -->
        <div class="mt-4 pt-4 border-t border-slate-800 text-center">
          <button 
            type="button" 
            onclick="openShareModal()" 
            class="inline-flex items-center gap-1.5 text-xs text-indigo-300 hover:text-white transition-colors bg-indigo-950/50 px-3 py-1.5 rounded-lg border border-indigo-800/40">
            <i data-lucide="qr-code" class="w-3.5 h-3.5"></i>
            <span>Connect other Phone / Laptop (QR Code)</span>
          </button>
        </div>
      </div>
    </div>

    <!-- ================= MAIN CHAT WINDOW ================= -->
    <div id="chat-container" class="hidden flex-1 flex flex-col bg-slate-900/80 border border-slate-800 md:rounded-2xl shadow-2xl backdrop-blur-xl overflow-hidden h-full">
      
      <!-- Top Navbar -->
      <header class="h-16 px-4 border-b border-slate-800/80 bg-slate-900/90 flex items-center justify-between shrink-0 z-20">
        
        <!-- Left: Room & Passcode Info -->
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-600 to-purple-600 flex items-center justify-center text-white font-bold shadow-md shrink-0">
            <i data-lucide="message-square" class="w-5 h-5"></i>
          </div>
          <div>
            <div class="flex items-center gap-2">
              <h2 class="font-bold text-white text-sm sm:text-base leading-tight">LAN Room</h2>
              <button 
                onclick="copyPasscode()" 
                title="Click to copy passcode" 
                class="group inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-950/80 border border-indigo-700/50 text-indigo-300 font-mono text-xs hover:bg-indigo-900/60 transition-colors">
                <i data-lucide="key" class="w-3 h-3 text-indigo-400"></i>
                <span id="header-passcode-display">••••••</span>
                <i data-lucide="copy" class="w-2.5 h-2.5 opacity-60 group-hover:opacity-100 transition-opacity"></i>
              </button>
            </div>
            <div class="flex items-center gap-2 text-xs text-slate-400 mt-0.5">
              <span class="flex items-center gap-1">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span id="connection-status">Live</span>
              </span>
              <span>•</span>
              <span id="active-count-badge" class="text-slate-300 font-medium">1 Online</span>
            </div>
          </div>
        </div>

        <!-- Right: Action Icons -->
        <div class="flex items-center gap-1.5 sm:gap-2">
          
          <!-- Sound Toggle -->
          <button 
            id="btn-sound-toggle"
            onclick="toggleSound()" 
            title="Toggle notification sound" 
            class="p-2 rounded-xl text-slate-300 hover:text-white hover:bg-slate-800 transition-all">
            <i data-lucide="volume-2" id="sound-icon" class="w-5 h-5"></i>
          </button>

          <!-- QR Share Modal -->
          <button 
            onclick="openShareModal()" 
            title="Invite & QR Code for local network" 
            class="p-2 rounded-xl text-indigo-300 hover:text-white hover:bg-indigo-950/60 border border-indigo-800/40 transition-all flex items-center gap-1.5 text-xs font-medium">
            <i data-lucide="qr-code" class="w-4 h-4"></i>
            <span class="hidden sm:inline">Invite / QR</span>
          </button>

          <!-- Drawer Toggle for Members -->
          <button 
            id="btn-drawer-toggle"
            onclick="toggleMembersDrawer()" 
            title="View Online Users" 
            class="p-2 rounded-xl text-slate-300 hover:text-white hover:bg-slate-800 transition-all relative">
            <i data-lucide="users" class="w-5 h-5"></i>
            <span id="drawer-pill-badge" class="absolute -top-0.5 -right-0.5 w-4 h-4 bg-indigo-600 text-white rounded-full text-[10px] flex items-center justify-center font-bold">1</span>
          </button>

          <!-- Leave Chat / Logout -->
          <button 
            onclick="leaveChat()" 
            title="Switch Passcode / Exit" 
            class="p-2 rounded-xl text-slate-400 hover:text-rose-400 hover:bg-rose-950/30 transition-all">
            <i data-lucide="log-out" class="w-5 h-5"></i>
          </button>
        </div>
      </header>

      <!-- Main Layout Body (Chat Feed + Sidebar) -->
      <div class="flex-1 flex overflow-hidden relative">
        
        <!-- Chat Area -->
        <main class="flex-1 flex flex-col h-full overflow-hidden relative bg-slate-950/40">
          
          <!-- Message Feed -->
          <div id="messages-feed" class="flex-1 overflow-y-auto p-4 space-y-3.5 scroll-smooth custom-scrollbar">
            <!-- Messages rendered dynamically -->
          </div>

          <!-- Typing Indicator -->
          <div id="typing-indicator" class="h-6 px-4 flex items-center gap-2 text-xs text-indigo-300 italic opacity-0 transition-opacity duration-200">
            <div class="flex gap-1 items-center">
              <span class="w-1.5 h-1.5 rounded-full bg-indigo-400 animate-bounce"></span>
              <span class="w-1.5 h-1.5 rounded-full bg-indigo-400 animate-bounce [animation-delay:0.2s]"></span>
              <span class="w-1.5 h-1.5 rounded-full bg-indigo-400 animate-bounce [animation-delay:0.4s]"></span>
            </div>
            <span id="typing-text">Someone is typing...</span>
          </div>

          <!-- Scroll to Bottom Floating Button -->
          <button 
            id="btn-scroll-bottom" 
            onclick="scrollToBottom(true)"
            class="hidden absolute bottom-20 right-6 p-2.5 rounded-full bg-indigo-600/90 text-white shadow-xl hover:bg-indigo-500 backdrop-blur-md transition-all z-20">
            <i data-lucide="arrow-down" class="w-4 h-4"></i>
          </button>

          <!-- Quick Emoji Pill Bar -->
          <div class="px-4 py-1.5 border-t border-slate-800/60 bg-slate-900/60 flex items-center gap-1.5 overflow-x-auto no-scrollbar">
            <span class="text-[11px] text-slate-400 shrink-0 select-none mr-1">Quick:</span>
            <button onclick="insertEmoji('👍')" class="px-2 py-0.5 rounded-md hover:bg-slate-800 text-sm transition-colors">👍</button>
            <button onclick="insertEmoji('❤️')" class="px-2 py-0.5 rounded-md hover:bg-slate-800 text-sm transition-colors">❤️</button>
            <button onclick="insertEmoji('😂')" class="px-2 py-0.5 rounded-md hover:bg-slate-800 text-sm transition-colors">😂</button>
            <button onclick="insertEmoji('🎉')" class="px-2 py-0.5 rounded-md hover:bg-slate-800 text-sm transition-colors">🎉</button>
            <button onclick="insertEmoji('🔥')" class="px-2 py-0.5 rounded-md hover:bg-slate-800 text-sm transition-colors">🔥</button>
            <button onclick="insertEmoji('🚀')" class="px-2 py-0.5 rounded-md hover:bg-slate-800 text-sm transition-colors">🚀</button>
            <button onclick="insertEmoji('👀')" class="px-2 py-0.5 rounded-md hover:bg-slate-800 text-sm transition-colors">👀</button>
            <button onclick="insertEmoji('💯')" class="px-2 py-0.5 rounded-md hover:bg-slate-800 text-sm transition-colors">💯</button>
          </div>

          <!-- Message Input Bar -->
          <footer class="p-3 sm:p-4 bg-slate-900/90 border-t border-slate-800/80">
            <form id="chat-input-form" onsubmit="event.preventDefault(); sendMessage();" class="flex items-end gap-2">
              
              <!-- File Attachment Trigger -->
              <input type="file" id="file-input" class="hidden" onchange="handleFileSelected(event)" />
              <button 
                type="button" 
                onclick="document.getElementById('file-input').click()" 
                title="Send Photo / File"
                class="p-2.5 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition-colors shrink-0">
                <i data-lucide="paperclip" class="w-5 h-5"></i>
              </button>

              <!-- Textarea Input -->
              <div class="flex-1 relative bg-slate-800/70 rounded-xl border border-slate-700/80 focus-within:border-indigo-500 focus-within:ring-1 focus-within:ring-indigo-500 transition-all">
                <textarea 
                  id="message-text" 
                  rows="1" 
                  placeholder="Type a message... (Enter to send, Shift+Enter for newline)" 
                  class="w-full py-2.5 px-3 bg-transparent text-sm text-white placeholder-slate-500 resize-none focus:outline-none max-h-32 custom-scrollbar"
                  oninput="handleInputTyping(event)"
                  onkeydown="handleKeyDown(event)"></textarea>
              </div>

              <!-- Send Button -->
              <button 
                type="submit" 
                id="btn-send-message"
                class="p-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 active:scale-95 text-white shadow-lg shadow-indigo-600/30 transition-all shrink-0">
                <i data-lucide="send" class="w-5 h-5"></i>
              </button>
            </form>
          </footer>
        </main>

        <!-- Right Side: Online Members Sidebar / Drawer -->
        <aside id="members-drawer" class="fixed md:static inset-y-0 right-0 z-30 w-72 bg-slate-900 border-l border-slate-800 flex flex-col transform translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out">
          <div class="p-4 border-b border-slate-800 flex items-center justify-between">
            <div class="flex items-center gap-2">
              <i data-lucide="users" class="w-4 h-4 text-indigo-400"></i>
              <h3 class="font-bold text-sm text-white">Online in this Room</h3>
            </div>
            <button onclick="toggleMembersDrawer()" class="md:hidden text-slate-400 hover:text-white">
              <i data-lucide="x" class="w-5 h-5"></i>
            </button>
          </div>

          <div id="members-list" class="flex-1 overflow-y-auto p-3 space-y-1.5 custom-scrollbar">
            <!-- Members list injected by JS -->
          </div>

          <!-- Footer user profile badge -->
          <div class="p-3.5 border-t border-slate-800 bg-slate-950/40 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
              <div id="my-avatar-badge" class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold text-white shadow-sm">
                U
              </div>
              <div class="overflow-hidden">
                <p id="my-username-badge" class="text-xs font-semibold text-white truncate">You</p>
                <p class="text-[10px] text-emerald-400 flex items-center gap-1">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Active
                </p>
              </div>
            </div>
          </div>
        </aside>
      </div>
    </div>
  </div>

  <!-- ================= SHARE / QR MODAL ================= -->
  <div id="share-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-md hidden">
    <div class="w-full max-w-sm bg-slate-900 border border-slate-800 rounded-2xl p-5 sm:p-6 shadow-2xl relative text-center max-h-[92vh] overflow-y-auto custom-scrollbar">
      <button onclick="closeShareModal()" class="absolute top-4 right-4 text-slate-400 hover:text-white p-1">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>

      <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-indigo-950 border border-indigo-800/60 text-indigo-400 mb-2">
        <i data-lucide="qr-code" class="w-6 h-6"></i>
      </div>
      <h3 class="text-lg font-bold text-white">Join via Local Wi-Fi</h3>
      <p class="text-xs text-slate-400 mt-0.5">Scan from any phone on this Wi-Fi to join chat</p>

      <!-- QR Code Image Canvas -->
      <div class="my-3 p-3 bg-white rounded-xl inline-block shadow-inner mx-auto">
        <div id="modal-qr-canvas" class="w-44 h-44 flex items-center justify-center"></div>
      </div>

      <!-- LAN URL Box -->
      <div class="space-y-1.5 text-left">
        <label class="block text-[11px] font-semibold text-slate-400 uppercase">Direct Browser URL</label>
        <div class="flex items-center gap-2 p-2 bg-slate-800 rounded-lg border border-slate-700">
          <input type="text" id="share-url-input" readonly value="<?php echo htmlspecialchars($lanBaseUrl); ?>" class="flex-1 bg-transparent text-xs font-mono text-indigo-300 focus:outline-none truncate" />
          <button onclick="copyShareUrl()" class="px-2.5 py-1 bg-indigo-600 hover:bg-indigo-500 text-white rounded text-xs font-medium transition-colors shrink-0">
            Copy
          </button>
        </div>
      </div>

      <!-- Passcode Display -->
      <div class="mt-2.5 p-2 bg-slate-950/60 border border-slate-800 rounded-lg flex items-center justify-between text-xs">
        <span class="text-slate-400">Current Room Passcode:</span>
        <span id="modal-passcode-text" class="font-mono font-bold text-indigo-400">team123</span>
      </div>

      <!-- Mobile Browser Security Guidance Note -->
      <div class="mt-3 p-2.5 bg-indigo-950/40 border border-indigo-800/40 rounded-xl text-left flex items-start gap-2">
        <i data-lucide="shield-check" class="w-4 h-4 text-indigo-400 shrink-0 mt-0.5"></i>
        <div class="text-[11px] text-slate-300 leading-tight">
          <p class="font-semibold text-indigo-300 mb-0.5">Phone Browser "Not Secure" notice:</p>
          <p class="text-slate-400">This is 100% normal for local Wi-Fi IP addresses. Tap <em>"Advanced" &rarr; "Proceed" / "Continue"</em> if your mobile browser prompts you.</p>
        </div>
      </div>
    </div>
  </div>

  <!-- ================= IMAGE LIGHTBOX MODAL ================= -->
  <div id="lightbox-modal" onclick="closeLightbox()" class="fixed inset-0 z-50 bg-black/90 backdrop-blur-md hidden flex items-center justify-center p-4">
    <img id="lightbox-image" src="" alt="Enlarged view" class="max-h-[90vh] max-w-[90vw] rounded-xl object-contain shadow-2xl" />
  </div>

  <!-- Toast Notification Container -->
  <div id="toast-container" class="fixed bottom-5 left-1/2 -translate-x-1/2 z-50 flex flex-col gap-2 pointer-events-none"></div>

  <!-- App Scripts -->
  <script src="js/chat.js"></script>
  <script>
    lucide.createIcons();
  </script>
</body>
</html>
