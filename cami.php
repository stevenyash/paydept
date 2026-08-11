<?php
	 ?>
	<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="icon" type="image/jpeg" href="divine.jpeg">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
	<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
  <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
<style>
body {
  margin: 0;
  font-family: Arial, Helvetica, sans-serif;
  background-color:white;
	margin-left:25px;
}

.topnav {
  overflow: hidden;
  background-color: rgb(138, 33, 226);
	width: 100%;
	margin-top: 5px;
	margin-right:20px;
	margin-bottom: 5px;
}

.topnav a {
  float: left;
  display: block;
  color: #f2f2f2;
  text-align: center;
  padding: 14px 16px;
  text-decoration: none;
  font-size: 17px;
	background-color: rgb(138, 33, 226);
	margin-left:30px;
}
.topnav logo {
  margin-left: 30px;
  background-color:#ffffff;
}

.topnav a:hover {
  background-color: #04AA6D;
  color: white;
}

.topnav a.active {
  background-color: #04AA6D;
  color: white;
}

.topnav .icon {
  display: none;
}
.threecolumn {
  column-count: 3;
}
.fourcolumn {
  column-count: 4;
}

@media screen and (max-width: 600px) {
  .topnav a:not(:first-child) {display: none;}
  .topnav a.icon {
    float: right;
    display: block;
  }
}

@media screen and (max-width: 600px) {
  .topnav.responsive {position: relative;}
  .topnav.responsive .icon {
    position: absolute;
    right: 0;
    top: 0;
  }
  .topnav.responsive a {
    float: none;
    display: block;
    text-align: left;
  }
}
	.search{
		float: right;
	}
	.logo{
	float: left;
	}
</style>
</head>
<body>

<div class="topnav">
	<div class="logo">
		<img src="favicon.png" alt="Logo" width="70px" height="50px"></div>

  <a href="index.php" class="active">Home</a>
  <a href="about.php">About Us</a>
  <a href="resources.php">Resources</a>
  <a href="prayers.php">Prayers</a>
  <a href="donate.php">Donate</a>
  <a href="contact.php">Contact Us</a>
  <a href="myaccount.php">My Account</a>
  <a href="javascript:void(0);" class="icon" onclick="myFunction()">
    <i class="fa fa-bars"></i>
  </a>
		<div class="search" style="margin-top:10px;">
    <input type="text" placeholder="Search">
    <button type="submit">Search</button>
  </div>
</div>


	<div class="form-group col-lg-10" style="background-color: rgb(138, 33, 226); height:500px; margin-left:100px;">
		<div style="background-color: white; height:470px; margin-top:15px;">
			
			 <form class="form-horizontal" name="activityform" method="POST" action="nyaba.php"  >
	 <div class="unwrap">
         <div class="bg-cover">
            <div class="container container-md pv-lg">
               <div class="text-center mb-lg pb-lg">
                  <div class="h4 text-bold" style="color:blue;">User Registration</div>
               </div>
            </div>
         </div>
      </div>
      <div class="form-group">
       <label class="col-lg-2 control-label">Name</label>
       <div class="col-lg-9">
        <input class="form-control" type="text" name="name" id="name" required="true"  placeholder="Enter full name"/>
      </div>
    </div>
    <div class="form-group">
     <label class="col-lg-2 control-label">Phone</label>
     <div class="col-lg-9">
      <input class="form-control" type="text" name="phonenumber" id="phonenumber"  required="true"  placeholder="0721850599"/>
    </div>
   </div>
        <!--<div class="form-group">
          <label class="col-lg-2 control-label">Billable</label>
          <div class="col-lg-9">
            <select  class="form-control" name="userAccount" ng-model="activity.billable" ng-required="true">
                  <option value="Yes">Yes</option>
                  <option value="No">No</option>  
            </select>   
          </div>
      </div>-->
	<div class="form-group">
     <label class="col-lg-2 control-label">Email</label>
     <div class="col-lg-9">
      <input class="form-control" type="email" name="emailaddress" id="emailaddress"  required="true"  placeholder="johndoe@example.com"/>
    </div>
   </div>
          <div class="form-group">
     <label class="col-lg-2 control-label">Password</label>
     <div class="col-lg-9">
      <input class="form-control" type="password" name="password" id="password"  required="true"  placeholder="************"/>
    </div>
   </div>
<div class="form-group">
     <label class="col-lg-2 control-label">Confirm Password</label>
     <div class="col-lg-9">
      <input class="form-control" type="password" name="cpassword" id="cpassword"  required="true"  placeholder="************"/>
    </div>
   </div>
   
   
   
   <div class="form-group">
   <div class="col-lg-offset-3 col-lg-9">
    <button class="btn btn-info btn-sm">Register</button>
   </div>
   </div>
	<div class="form-group">
   <div class="col-lg-offset-3 col-lg-9">
	   <div class="h4 text-bold">Already registered? <a href="">Login here</a></div>
   </div>
   </div>
	
   </form>

		</div>
  </div>


<script>
function myFunction() {
  var x = document.getElementById("myTopnav");
  if (x.className === "topnav") {
    x.className += " responsive";
  } else {
    x.className = "topnav";
  }
}
</script>
 <p><hr><p/>
</body>
</html>
