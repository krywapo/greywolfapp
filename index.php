<!DOCTYPE html>
<html lang="pl">
<meta charset="UTF-8">
<title>Greywolf - Raporty</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
<link rel="stylesheet" href="style.css">
<body>

<?php
  require_once('vendor/autoload.php');

  $client = new \GuzzleHttp\Client();

  $time_start = '00:00:01';
  $time_end = '23:59:59';

  if($_GET['type']) {
    $data_type = $_GET['type'];
  }
  if($_GET['date_begin']) {
    $date_begin = $_GET['date_begin'];
    $date_begin_full = $date_begin.' '.$time_start;
  }
  if($_GET['date_end']) {
    $date_end = $_GET['date_end'];
    $date_end_full = $date_end.' '.$time_end;
  }
  if($_GET['paid']) {
    $paid = $_GET['paid'];
  }

  $response = $client->request('POST', 'https://shop28903-1.iai-shop.com/api/admin/v3/orders/orders/get', [
    'body' => '{"params":{"resultsLimit":200, "ordersRange":{"ordersDateRange":{"ordersDateType":"add","ordersDateBegin":"'.$date_begin_full.'","ordersDateEnd":"'.$date_end_full.'"}}}}',
    'headers' => [
      'X-API-KEY' => 'censored',
      'accept' => 'application/json',
      'content-type' => 'application/json',
    ],
  ]);
 
  ?>

  <div class="col-md-6 col-sm-10 ms-auto me-auto">

    <div class="logo">
      <a href="/">
        <img src="logo-g1.png" alt="">
      </a>
    </div>

    <form action="">
      <div class="form-group mb-2">
        <label for="selectCourier" class="form-label">Przewoźnik</label>
        <select name="type" id="selectCourier" class="form-select" aria-label="Default select example">
          <option selected value="all">Wszyscy</option>
          <option value="Poczta Polska Pocztex Kurier doręczenie do automatu lub punktu odbioru">Poczta Polska Pocztex Kurier doręczenie do automatu lub punktu odbioru</option>
          <option value="Poczta Polska Pocztex Kurier doręczenie pod wskazany adres">Poczta Polska Pocztex Kurier doręczenie pod wskazany adres</option>
          <option value="InPost Kurier - standard">InPost Kurier - standard</option>
          <option value="InPost Paczkomaty 24/7 - wszystkie rozmiary">InPost Paczkomaty 24/7 - wszystkie rozmiary</option>
          <option value="GLS">GLS</option>
          <option value="Kurier dla zamówień niestandardowych">Kurier dla zamówień niestandardowych</option>
        </select>
      </div>
      <div class="form-group mb-2">
        <label for="date_begin" class="form-label">Data początkowa</label>
        <input type="date" class="form-control" id="date_begin" name="date_begin" placeholder="Data początkowa" value="<?php echo $date_begin; ?>">
      </div>
      <div class="form-group mb-3">
        <label for="date_end" class="form-label">Data końcowa</label>
        <input type="date" class="form-control" id="date_end" name="date_end" placeholder="Data końcowa" value="<?php echo $date_end; ?>">
      </div>
      <div class="form-group mb-3">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" value="true" id="paid" name="paid">
          <label class="form-check-label" for="paid">
            Opłacone (w tym pobranie)
          </label>
        </div>
      </div>
      <button type="submit" class="btn btn-secondary">Generuj raport</button>
    </form>

    <br/>
    <a href="/sale.php">
      <button class="btn btn-light">Najlepsza sprzedaż</button>
    </a>
    <a href="/avaibility_check.php">
      <button class="btn btn-light">Dostępność</button>
    </a>
  </div> 

  <?php

  $array_data = json_decode($response->getBody());

  if(!empty($data_type)) :

    echo '<div class="col-md-10 col-sm-12 ms-auto me-auto mt-5">'; 
    echo '<table class="table table-striped" id="reportTable">';
    echo '<thead class="table-dark">';
    echo '<tr><td>MODEL</td><td>PRZEWOŹNIK</td><td>DATA</td><td>ILOŚĆ</td><td>STAN MAG.</td><td>OPŁACONE</td><td>STATUS</td></tr>'; 
    echo '</thead>';

    foreach($array_data as $array_single) {

      if($data_type == 'all') :

        foreach($array_single as $array) {
          $last_payment = end($array->orderDetails->prepaids);
            
          if($last_payment->paymentStatus == 'y') {
            $payment = 'TAK';
          } else {
            if($array->orderDetails->payments->orderPaymentType == 'cash_on_delivery') {
              $payment = 'TAK (pobranie)';
            } else {
              $payment = 'NIE';
            }    
          }

          // SORT paid only
          if($paid == 'true' && $array->orderDetails->orderStatus != 'finished' && $array->orderDetails->orderStatus != 'false') {
            // if($array->orderDetails->prepaids[0]->paymentStatus == 'y') {
            if($payment == 'TAK' || $payment == 'TAK (pobranie)') {

              $products_array = $array->orderDetails->productsResults;
              foreach($products_array as $product) {    
                echo '<tr>'; 
                echo '<td>'.$product->productSizeCodeExternal.'</td>';
                echo '<td>'.$array->orderDetails->dispatch->courierName.'</td>';
                echo '<td>'.$array->orderDetails->orderAddDate.'</td>';
                echo '<td>'.$product->productQuantity.'</td>';
                echo '<td>'.quantity($product->productSizeCodeExternal).'</td>';
                echo '<td>'.$payment.'</td>';
                echo '<td>'.$array->orderDetails->orderStatus.'</td>';
                echo '</tr>';
              }
            }
          } 
          else {
            if($array->orderDetails->orderStatus != 'finished' && $array->orderDetails->orderStatus != 'false') {
              $products_array = $array->orderDetails->productsResults;
              foreach($products_array as $product) {    
                echo '<tr>'; 
                echo '<td>'.$product->productSizeCodeExternal.'</td>';
                echo '<td>'.$array->orderDetails->dispatch->courierName.'</td>';
                echo '<td>'.$array->orderDetails->orderAddDate.'</td>';
                echo '<td>'.$product->productQuantity.'</td>';
                echo '<td>'.quantity($product->productSizeCodeExternal).'</td>';
                echo '<td>'.$payment.'</td>';
                echo '<td>'.$array->orderDetails->orderStatus.'</td>';
                echo '</tr>';
              }
            }
          }
        
        }

      else :
        
        foreach($array_single as $array) {
          if($array->orderDetails->dispatch->courierName == $data_type) {

            // SET TAK/NIE if paid
            $last_payment = end($array->orderDetails->prepaids);

            if($last_payment->paymentStatus == 'y') {
              $payment = 'TAK';
            } else {
              if($array->orderDetails->payments->orderPaymentType == 'cash_on_delivery') {
                $payment = 'TAK (pobranie)';
              } else {
                $payment = 'NIE';
              }    
            }

            // SORT paid only
            if($paid == 'true' && $array->orderDetails->orderStatus != 'finished' && $array->orderDetails->orderStatus != 'false') {
              // if($array->orderDetails->prepaids[0]->paymentStatus == 'y') {
              if($payment == 'TAK' || $payment == 'TAK (pobranie)') {

                $products_array = $array->orderDetails->productsResults;
                foreach($products_array as $product) {    
                  echo '<tr>'; 
                  echo '<td>'.$product->productSizeCodeExternal.'</td>';
                  echo '<td>'.$array->orderDetails->dispatch->courierName.'</td>';
                  echo '<td>'.$array->orderDetails->orderAddDate.'</td>';
                  echo '<td>'.$product->productQuantity.'</td>';
                  echo '<td>'.quantity($product->productSizeCodeExternal).'</td>';
                  echo '<td>'.$payment.'</td>';
                  echo '<td>'.$array->orderDetails->orderStatus.'</td>';
                  echo '</tr>';
                  
                }
              }
            } else {
              if($array->orderDetails->orderStatus != 'finished' && $array->orderDetails->orderStatus != 'false') {
                $products_array = $array->orderDetails->productsResults;
                foreach($products_array as $product) {    
                  echo '<tr>'; 
                  echo '<td>'.$product->productSizeCodeExternal.'</td>';
                  echo '<td>'.$array->orderDetails->dispatch->courierName.'</td>';
                  echo '<td>'.$array->orderDetails->orderAddDate.'</td>';
                  echo '<td>'.$product->productQuantity.'</td>';
                  echo '<td>'.quantity($product->productSizeCodeExternal).'</td>';
                  echo '<td>'.$payment.'</td>';
                  echo '<td>'.$array->orderDetails->orderStatus.'</td>';
                  echo '</tr>';
                }
              }
            }
          }
        }

      endif;

    }

    echo '<div>';
    echo '</table>';

    ?><button id="btnExport" class="btn btn-dark" onclick="exportReportToExcel()">Pobierz raport</button><?php

  endif;
?>

<script>
  function exportReportToExcel() {
    TableToExcel.convert(document.getElementById("reportTable"), {
      name: "report.xlsx",
    });
  }

  let dataType = '<?= $data_type; ?>';

  if(dataType != '') {
    document.getElementById('selectCourier').value = '<?= $data_type; ?>';
  } else {
    document.getElementById('selectCourier').value = 'all';
  }

  let checked = '<?= $paid ?>';

  if(checked == 'true') {
    document.getElementById('paid').checked = true;
  }
</script>

<script type="text/javascript" src="tableToExcel.js"></script>




<?php


function quantity($size_name) {
  $client2 = new \GuzzleHttp\Client();

  $response2 = $client2->request('GET', 'https://shop28903-1.iai-shop.com/api/admin/v3/products/stocks?products={"identType":"codeExtern","identValue":"'.$size_name.'"}', [
    'headers' => [
      'X-API-KEY' => 'censored',
      'accept' => 'application/json',
    ],
  ]);
  
  $data2 = json_decode($response2->getBody());
  $stocks = $data2->results[0]->quantities->stocks;

  if($stocks == NULL) {
    return '0';
  }
  
  foreach($stocks[0]->sizes as $size) {
    
    if($size->product_sizecode == $size_name) {
      return $size->quantity;
    }
  }
}

?>




</body>
</html>