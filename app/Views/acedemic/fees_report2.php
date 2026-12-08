<?= $this->extend('layout/tempmain') ?>

<?= $this->section('links') ?>
<?= $this->endSection('links') ?>

<?= $this->section('content') ?>
<link href="assets/css/vendor.min.css" rel="stylesheet" />
<link href="assets/css/default/app.min.css" rel="stylesheet" />


<link href="assets/plugins/datatables.net-bs5/css/dataTables.bootstrap5.min.css" rel="stylesheet" />
<link href="assets/plugins/datatables.net-responsive-bs5/css/responsive.bootstrap5.min.css" rel="stylesheet" />
<link href="assets/plugins/datatables.net-buttons-bs5/css/buttons.bootstrap5.min.css" rel="stylesheet" />


<div class="menu-item d-flex">
<a href="javascript:;" class="app-sidebar-minify-btn ms-auto d-flex align-items-center text-decoration-none" data-toggle="app-sidebar-minify"><i class="fa fa-angle-double-left"></i></a>
</div>

</div>

</div>

</div>
<div class="app-sidebar-bg" data-bs-theme="dark"></div>
<div class="app-sidebar-mobile-backdrop"><a href="#" data-dismiss="app-sidebar-mobile" class="stretched-link"></a></div>


<div id="content" class="app-content">


<div class="row">

<div class="col-xl-12">

<div class="panel panel-inverse" data-sortable-id="form-validation-1">

<div class="panel-heading">
<h3 class="panel-title">	
Reports</h3>
</div>


<div class="panel-body">

    <?php if (!empty($allowedReports['daily_collection_report'])): ?>
        <p>1.<a href="<?=base_url();?>daily_collection_report" name="" style="color:blue;"> Daily Collection Report</a></p>
    <?php else: ?>
        <p>1. <small class="text-danger">You don't have access.</small></p>
    <?php endif; ?>

    <?php if (!empty($allowedReports['bus_collection_report'])): ?>
        <p>2.<a href="<?=base_url();?>bus_collection_report" name="" style="color:blue;"> Bus Collection Report</a></p>
    <?php else: ?>
        <p>2. <small class="text-danger">You don't have access.</small></p>
    <?php endif; ?>

    <?php if (!empty($allowedReports['student_fees_report'])): ?>
        <p>3.<a href="<?=base_url();?>student_fees_report" name="" style="color:blue;"> Student Fees Report</a></p>
    <?php else: ?>
        <p>3. <small class="text-danger">You don't have access.</small></p>
    <?php endif; ?>

    <?php if (!empty($allowedReports['balance_student_report'])): ?>
        <p>4.<a href="<?=base_url();?>balance_on_student" name="" style="color:blue;"> Balance On Student</a></p>
    <?php else: ?>
        <p>4. <small class="text-danger">You don't have access.</small></p>
    <?php endif; ?>

    <?php if (!empty($allowedReports['balance_bus_report'])): ?>
        <p>5.<a href="<?=base_url();?>balance_bus" name="" style="color:blue;"> Balance On Student (Bus)</a></p>
    <?php else: ?>
        <p>5. <small class="text-danger">You don't have access.</small></p>
    <?php endif; ?>

    <?php if (!empty($allowedReports['balance_only_outstanding'])): ?>
        <p>6.<a href="<?=base_url();?>balance_only_outstanding" name="" style="color:blue;"> Balance On Student (ONLY OUTSTANDING) NEW</a></p>
    <?php else: ?>
        <p>6. <small class="text-danger">You don't have access.</small></p>
    <?php endif; ?>

    <!--<p>7.<a href="<?=base_url();?>section_wise" name="" style="color:blue;"> Student Fees Report (SECTION WISE)</a></p>-->

    <?php if (!empty($allowedReports['fees_concession_report'])): ?>
        <p>7.<a href="<?=base_url();?>fees_consession_report" name="" style="color:blue;"> Fees Consession Report (Management Consession)</a></p>
    <?php else: ?>
        <p>7. <small class="text-danger">You don't have access.</small></p>
    <?php endif; ?>

    <!--<p>9.<a href="<?=base_url();?>balance_less_paid" name="" style="color:blue;"> Balance On Student (Less Paid) NEW</a></p>-->
    <!--<p>10.<a href="<?=base_url();?>scholarship_form_not_submitted_ref" name="" style="color:blue;"> Scholarship Form Not Submited</a></p>-->
    <!--<p>11.<a href="<?=base_url();?>scholarship_form_not_submitted" name="" style="color:blue;"> Scholarship Form Not Submited By Reference</a></p>-->
    <!--<p>12.<a href="<?=base_url();?>balance_student_reference" name="" style="color:blue;"> Balance of Student By Reference</a></p>-->

    <?php if (!empty($allowedReports['bus_fees_report'])): ?>
        <p>8.<a href="<?=base_url();?>bus_fees_report" name="" style="color:blue;"> Bus Fees Report</a></p>
    <?php else: ?>
        <p>8. <small class="text-danger">You don't have access.</small></p>
    <?php endif; ?>

</div>


<div class="hljs-wrapper">
<pre><code class="html" data-url="<?= base_url('assets/data/form-validation/code-1.json'); ?>"></code></pre>
</div>

</div>

</div>



</div>

</div>

</div>



<a href="javascript:;" class="btn btn-icon btn-circle btn-theme btn-scroll-to-top" data-toggle="scroll-to-top"><i class="fa fa-angle-up"></i></a>

</div>
<script>
// Hide the div initially
document.addEventListener("DOMContentLoaded", function() {
  var divToHide = document.getElementById("tableDiv");
  divToHide.style.display = "none";
});

// Add event listener to search button
document.getElementById("searchBtn").addEventListener("click", function() {
  // Show the div with id "tableDiv"
  var divToShow = document.getElementById("tableDiv");
  divToShow.style.display = "block"; // Set the display property to "block" to show the div
});
</script>

<script src="assets/js/vendor.min.js" type="6d06734b60a66024f3330210-text/javascript"></script>
<script src="assets/js/app.min.js" type="6d06734b60a66024f3330210-text/javascript"></script>


<script src="assets/plugins/datatables.net/js/jquery.dataTables.min.js" type="6d06734b60a66024f3330210-text/javascript"></script>
<script src="assets/plugins/datatables.net-bs5/js/dataTables.bootstrap5.min.js" type="6d06734b60a66024f3330210-text/javascript"></script>
<script src="assets/plugins/datatables.net-responsive/js/dataTables.responsive.min.js" type="6d06734b60a66024f3330210-text/javascript"></script>
<script src="assets/plugins/datatables.net-responsive-bs5/js/responsive.bootstrap5.min.js" type="6d06734b60a66024f3330210-text/javascript"></script>
<script src="assets/plugins/datatables.net-buttons/js/dataTables.buttons.min.js" type="6d06734b60a66024f3330210-text/javascript"></script>
<script src="assets/plugins/datatables.net-buttons-bs5/js/buttons.bootstrap5.min.js" type="6d06734b60a66024f3330210-text/javascript"></script>
<script src="assets/plugins/datatables.net-buttons/js/buttons.colVis.min.js" type="6d06734b60a66024f3330210-text/javascript"></script>
<script src="assets/plugins/datatables.net-buttons/js/buttons.flash.min.js" type="6d06734b60a66024f3330210-text/javascript"></script>
<script src="assets/plugins/datatables.net-buttons/js/buttons.html5.min.js" type="6d06734b60a66024f3330210-text/javascript"></script>
<script src="assets/plugins/datatables.net-buttons/js/buttons.print.min.js" type="6d06734b60a66024f3330210-text/javascript"></script>
<script src="assets/plugins/pdfmake/build/pdfmake.min.js" type="6d06734b60a66024f3330210-text/javascript"></script>
<script src="assets/plugins/pdfmake/build/vfs_fonts.js" type="6d06734b60a66024f3330210-text/javascript"></script>
<script src="assets/plugins/jszip/dist/jszip.min.js" type="6d06734b60a66024f3330210-text/javascript"></script>
<script src="assets/js/demo/table-manage-buttons.demo.js" type="6d06734b60a66024f3330210-text/javascript"></script>
<script src="assets/plugins/@highlightjs/cdn-assets/highlight.min.js" type="6d06734b60a66024f3330210-text/javascript"></script>
<script src="assets/js/demo/render.highlight.js" type="6d06734b60a66024f3330210-text/javascript"></script>



<script src="cdn-cgi/scripts/7d0fa10a/cloudflare-static/rocket-loader.min.js" data-cf-settings="6d06734b60a66024f3330210-|49" defer>
    
</script>
<script>
    function search_student(str,method)
{

var url="<?= base_url('search_enquiry_name') ?>";
url=url+"?q="+str+"&method="+method;
url=url+"&sid="+Math.random();

    // Internet Explorer
   try { prodreq1 = new ActiveXObject("Msxml2.XMLHTTP"); }
   catch(e) {
      try { prodreq1 = new ActiveXObject("Microsoft.XMLHTTP"); }
      catch(oc) { prodreq1 = null; }
   }
   
      // Mozailla/Safari
   if (!prodreq1 && typeof XMLHttpRequest != "undefined") { prodreq1 = new XMLHttpRequest(); }
   // Call the processChange() function when the page has loaded

   if (prodreq1 != null) {
      prodreq1.onreadystatechange = function(){
	   
		  if(prodreq1.readyState ==4 && prodreq1.status == 200)
		  {	
		   final_text=prodreq1.responseText ;
		  document.getElementById("student_list").innerHTML=final_text;
		  }
		  
		  }
		   prodreq1.open("GET", url, true);
      prodreq1.send(null);
		  }
		  

}



function select_student_detail(id){
//reg_no
getObject('enquiry_no').value = id.value;
}

function myFunction() {
  var x = document.getElementById("search_enquiry_name").value ;

  getObject('enquiry_no').value = x.value;
}

</script>
<?= $this->endSection() ?>

