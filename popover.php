<?php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Popover Example</title>
	<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
    <style>
    </style>
</head>
<body>
	<div class="form-group">
    <div class="row"> <a class='danger' data-placement='bottom' title="Terms and Conditions Agreement" href='#'>Click</a> </div>
<div id="popover_content_wrapper" style="display: none; max-width: fit-content;margin-left: auto; margin-right: auto; margin-top:auto;">
  <div class="row" style="max-width: fit-content;margin-left: auto; margin-right: auto; margin-top:120px;">TERMS AND CONDITIONS OF USE.
These terms of Service  (“Terms”) contain the agreement  between you (Account holder)  hereinafter refered to as “You”, “Subscriber”, or  “Client” and Demoscad Limited hereinafter referred to as “Service Provider.” Service Provider agrees to provide the Service and User agrees to use the Service under the following terms.
1. Defination of Service
The Service, known as SkyTOP Construct platform (“Platform”), allows you to view content, interact with content, share content, and engage with other Subscribers. The Platform also allows Content Creators such as trainers, training insitutions and individuals earn from the content that they publish on the Platform.
2. Access to Platform
The Service is accessible by way of subscription and/or by any other model as may determined by Service Provider from time to time.  
3. Client Own Their Work
The Content Creator retains ownership rights to files, designs, models, data sets, images, documents or similar material it publishes on the Platform. 
4. What You Can’t Do On The Platform
4.1. You shall not use the Platform to:
a.	Do anything illegal (this includes posting, live steaming or distributing illegal content);
b.	Do anything that violates applicable anti-money laundering, counter terrorist financing, export controls and economic sanctions laws or regulations;
c.	Engage with minors in an exploitative or inappropriate way;
d.	Undermine the Platform’s operations or security;
e.	Engage in inauthentic commercial behaviours such as operating spam or impersonation accounts or by other similar means;
f.	Submit appeals, reports, notices or complaints which are manifestly unfounded;
g.	Extract any data or content from the Platform using any automated system or software that is not provided by Service Provider or approved in writing by Service Provider; or
h.	Use or attempt to use another user’s account without authorisation.
4.2. You must also not post, live stream or otherwise distribute any content on the Platform which:
a.	Infringes anyone else’s rights (such as intellectual property, privacy and/or personality rights of living or deceased people);
b.	Constitutes, encourages or provides instructions for a criminal offence, or dangerous activities that may lead to serious injury or death or self-harm;
c.	Spreads harmful misinformation such as misinformation that incites hate or prejudice or that misleads about or improperly influences elections or other civic processes;
d.	Contains a threat of any kind or which intimidates or harasses others, including posting any material that is intended to mock, humiliate, embarrass, intimidate, or hurt an individual;
e.	Is obscene, pornographic or which promotes sexually explicit material (e.g. by linking to adult or pornographic websites);
f.	Is hateful or inflammatory;</div>
</div>
	
	</div>

    <script>
$(document).ready(function(){
  $('.danger').popover({ 
    html : true,
    content: function() {
      return $('#popover_content_wrapper').html();
    }
  });
});
    </script>
</body>
</html>