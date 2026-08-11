<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Call JS Code</title>
<?php
$PhoneNumber ='0721850599';

if(mb_substr($PhoneNumber, 0, 3)!= 254)
{
   $y = '254'.($PhoneNumber * 1); 
}
$Phone ='0111850599';

$x = '254'.($PhoneNumber * 1);
$z = '254'.($Phone * 1);
echo $y;
echo "<br/>";
echo $z;
?>
</head>
<body>
</body>
</html>