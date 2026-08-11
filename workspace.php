<!DOCTYPE html>
<html lang="en"> 
  <style>

body {
  font-family: Arial, sans-serif;
  overflow: hidden; /* Hide horizontal overflow */
}

.marquee-container {
  white-space: nowrap; /* Ensure posts stay in a single line */
  position: relative; /* Position relative for absolute positioning of posts */
}

.post {
  display: inline-block; /* Display posts in a line */
  padding: 10px;
  background-color: #f0f0f0;
  margin-right: 20px;
  border-radius: 5px;
  position: absolute; /* Position posts absolutely within container */
  animation: marqueeAnimation 20s linear infinite; /* Marquee animation */
}

@keyframes marqueeAnimation {
  0% {
    transform: translateX(100%); /* Start off screen right */
  }
  100% {
    transform: translateX(-100%); /* Move off screen left */
  }
}



  </style>



<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Marquee with Different Posts</title>
<link rel="stylesheet" href="styles.css">
</head>
<body>

<div class="marquee-container" id="marqueeContainer">
  <div class="post" id="post1">First post: Lorem ipsum dolor sit amet.</div>
  <div class="post" id="post2">Second post: Consectetur adipiscing elit.</div>
  <div class="post" id="post3">Third post: Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.</div>
</div>

<script src="script.js"></script>
</body>
</html>
