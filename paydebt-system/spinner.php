<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page Navigation Spinner</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #6e8efb, #a777e3);
            color: #333;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            width: 100%;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            padding: 30px;
            text-align: center;
        }
        
        h1 {
            color: #6e8efb;
            margin-bottom: 20px;
            font-size: 2.5rem;
        }
        
        p {
            line-height: 1.6;
            margin-bottom: 25px;
            font-size: 1.1rem;
            color: #555;
        }
        
        .navigation {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin: 30px 0;
        }
        
        .nav-btn {
            background: #6e8efb;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 50px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(110, 142, 251, 0.4);
        }
        
        .nav-btn:hover {
            background: #5a7df9;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(110, 142, 251, 0.6);
        }
        
        .spinner-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s ease, visibility 0.3s ease;
        }
        
        .spinner-overlay.active {
            opacity: 1;
            visibility: visible;
        }
        
        .spinner {
            width: 70px;
            height: 70px;
            position: relative;
        }
        
        .spinner div {
            position: absolute;
            width: 100%;
            height: 100%;
            border: 5px solid transparent;
            border-top-color: #6e8efb;
            border-radius: 50%;
            animation: spin 1.2s cubic-bezier(0.5, 0, 0.5, 1) infinite;
        }
        
        .spinner div:nth-child(1) {
            animation-delay: -0.45s;
            border-top-color: #a777e3;
        }
        
        .spinner div:nth-child(2) {
            animation-delay: -0.3s;
            border-top-color: #6e8efb;
        }
        
        .spinner div:nth-child(3) {
            animation-delay: -0.15s;
            border-top-color: #84fab0;
        }
        
        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }
            100% {
                transform: rotate(360deg);
            }
        }
        
        .spinner-text {
            color: white;
            margin-top: 20px;
            font-size: 1.2rem;
            font-weight: 500;
            letter-spacing: 1px;
        }
        
        .code-container {
            background: #2d2d2d;
            color: #f8f8f2;
            border-radius: 8px;
            padding: 20px;
            margin-top: 30px;
            text-align: left;
            overflow-x: auto;
        }
        
        .code-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            color: #84fab0;
            font-weight: 600;
        }
        
        pre {
            white-space: pre-wrap;
            line-height: 1.5;
        }
        
        .comment {
            color: #75715e;
        }
        
        .selector {
            color: #a6e22e;
        }
        
        .property {
            color: #66d9ef;
        }
        
        .value {
            color: #ae81ff;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Page Navigation Spinner</h1>
        <p>This demo shows a stylish spinner that appears when navigating between pages. Click the navigation buttons below to see it in action.</p>
        
        <div class="navigation">
            <button class="nav-btn" id="home-btn">Home</button>
            <button class="nav-btn" id="about-btn">About</button>
            <button class="nav-btn" id="services-btn">Services</button>
            <button class="nav-btn" id="contact-btn">Contact</button>
        </div>
        
        <p>The spinner will appear for a few seconds simulating a page load, then will disappear. In a real application, you would tie this to your actual page navigation events.</p>
    </div>
    
    <div class="spinner-overlay" id="spinner-overlay">
        <div class="spinner-content">
            <div class="spinner">
                <div></div>
                <div></div>
                <div></div>
            </div>
            <div class="spinner-text">Loading page content...</div>
        </div>
    </div>
    
    <div class="code-container">
        <div class="code-header">
            <span>Implementation Code</span>
            <span>HTML, CSS & JavaScript</span>
        </div>
        <pre><code><span class="comment">&lt;!-- HTML for spinner --&gt;</span>
&lt;div class="spinner-overlay" id="spinner-overlay"&gt;
    &lt;div class="spinner-content"&gt;
        &lt;div class="spinner"&gt;
            &lt;div&gt;&lt;/div&gt;
            &lt;div&gt;&lt;/div&gt;
            &lt;div&gt;&lt;/div&gt;
        &lt;/div&gt;
        &lt;div class="spinner-text"&gt;Loading page content...&lt;/div&gt;
    &lt;/div&gt;
&lt;/div&gt;

<span class="comment">&lt;!-- CSS for spinner --&gt;</span>
<span class="selector">.spinner-overlay</span> {
    <span class="property">position</span>: <span class="value">fixed</span>;
    <span class="property">top</span>: <span class="value">0</span>;
    <span class="property">left</span>: <span class="value">0</span>;
    <span class="property">width</span>: <span class="value">100%</span>;
    <span class="property">height</span>: <span class="value">100%</span>;
    <span class="property">background</span>: <span class="value">rgba(0, 0, 0, 0.7)</span>;
    <span class="property">display</span>: <span class="value">flex</span>;
    <span class="property">justify-content</span>: <span class="value">center</span>;
    <span class="property">align-items</span>: <span class="value">center</span>;
    <span class="property">z-index</span>: <span class="value">9999</span>;
    <span class="property">opacity</span>: <span class="value">0</span>;
    <span class="property">visibility</span>: <span class="value">hidden</span>;
    <span class="property">transition</span>: <span class="value">opacity 0.3s ease, visibility 0.3s ease</span>;
}

<span class="selector">.spinner-overlay.active</span> {
    <span class="property">opacity</span>: <span class="value">1</span>;
    <span class="property">visibility</span>: <span class="value">visible</span>;
}

<span class="comment">&lt;!-- JavaScript to control spinner --&gt;</span>
&lt;script&gt;
    <span class="comment">// Show spinner function</span>
    function showSpinner() {
        document.getElementById('spinner-overlay').classList.add('active');
    }
    
    <span class="comment">// Hide spinner function</span>
    function hideSpinner() {
        document.getElementById('spinner-overlay').classList.remove('active');
    }
    
    <span class="comment">// Attach to navigation events</span>
    document.addEventListener('DOMContentLoaded', function() {
        <span class="comment">// Simulate navigation events</span>
        document.getElementById('home-btn').addEventListener('click', function() {
            showSpinner();
            setTimeout(hideSpinner, 2500); <span class="comment">// Simulate page load</span>
        });
        
        <span class="comment">// Add similar event listeners for other navigation buttons</span>
    });
&lt;/script&gt;</code></pre>
    </div>

    <script>
        // Get DOM elements
        const spinnerOverlay = document.getElementById('spinner-overlay');
        const navButtons = document.querySelectorAll('.nav-btn');
        
        // Function to show spinner
        function showSpinner() {
            spinnerOverlay.classList.add('active');
        }
        
        // Function to hide spinner
        function hideSpinner() {
            spinnerOverlay.classList.remove('active');
        }
        
        // Add click events to navigation buttons
        navButtons.forEach(button => {
            button.addEventListener('click', function() {
                showSpinner();
                
                // Simulate page loading with a timeout
                // In a real application, you would tie this to actual page load events
                setTimeout(function() {
                    hideSpinner();
                }, 300); // 2.5 seconds simulation
            });
        });
    </script>
</body>
</html>