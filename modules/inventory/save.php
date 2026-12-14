<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
$user = require_role(['owner']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location:index.php'); exit; }
try {
    csrf_check();
    $pdo=db(); set_app_user($pdo,(int)$user['user_id']);
    $id=(int)($_POST['id']??0);
    $data=[
      'sku'=>trim($_POST['sku']??''),'product_name'=>trim($_POST['product_name']??''),'size_kg'=>(float)($_POST['size_kg']??0),
      'product_type'=>$_POST['product_type']??'refill','unit_price'=>(float)($_POST['unit_price']??0),'cost_price'=>(float)($_POST['cost_price']??0),
      'stock_qty'=>(int)($_POST['stock_qty']??0),'reorder_level'=>(int)($_POST['reorder_level']??0)
    ];
    // LPG only: every product is a cylinder (refill or new tank) with a size in kg.
    if (!in_array($data['product_type'],['refill','new_tank'],true)||$data['size_kg']<=0) throw new RuntimeException('Choose Refill or New tank and enter the cylinder size in kg.');
    if ($data['sku']===''||$data['product_name']===''||$data['unit_price']<=0||$data['stock_qty']<0||$data['reorder_level']<0) throw new RuntimeException('Invalid product details.');
    $imagePath='assets/img/placeholder.png';
    if ($id) {
        $imageStmt=$pdo->prepare('SELECT image_path FROM products WHERE product_id=?');
        $imageStmt->execute([$id]);
        $imagePath=$imageStmt->fetchColumn();
    }
    if (!is_string($imagePath)||$imagePath==='') $imagePath='assets/img/placeholder.png';
    if (!empty($_FILES['image']['tmp_name'])) {
        $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
        $mime=mime_content_type($_FILES['image']['tmp_name']);
        if (!isset($allowed[$mime])||$_FILES['image']['size']>2*1024*1024) throw new RuntimeException('Upload a PNG, JPG, or WebP image under 2 MB.');
        $name='product-'.time().'-'.bin2hex(random_bytes(4)).'.'.$allowed[$mime];
        $dir=dirname(__DIR__,2).'/assets/img';
        if (!move_uploaded_file($_FILES['image']['tmp_name'],$dir.'/'.$name)) throw new RuntimeException('Could not save the image.');
        $imagePath='assets/img/'.$name;
    }
    if ($id) {
        // Stock isn't editable here: it changes only through sales, restocks and voids, which are all recorded.
        $sql='UPDATE products SET sku=?,product_name=?,size_kg=?,product_type=?,unit_price=?,cost_price=?,reorder_level=?,image_path=? WHERE product_id=?';
        $stmt=$pdo->prepare($sql);$stmt->execute([$data['sku'],$data['product_name'],$data['size_kg'],$data['product_type'],$data['unit_price'],$data['cost_price'],$data['reorder_level'],$imagePath,$id]);
    } else {
        $sql='INSERT INTO products (sku,product_name,size_kg,product_type,unit_price,cost_price,stock_qty,reorder_level,image_path) VALUES (?,?,?,?,?,?,?,?,?)';
        $stmt=$pdo->prepare($sql);$stmt->execute([$data['sku'],$data['product_name'],$data['size_kg'],$data['product_type'],$data['unit_price'],$data['cost_price'],$data['stock_qty'],$data['reorder_level'],$imagePath]);
        if ($data['stock_qty']>0) {
            $pdo->prepare("INSERT INTO stock_movements (product_id,movement_type,qty,reference_table,reference_id,user_id,notes) VALUES (?,'adjustment',?,'products',?,?,'Opening stock')")
                ->execute([(int)$pdo->lastInsertId(),$data['stock_qty'],(int)$pdo->lastInsertId(),(int)$user['user_id']]);
        }
    }
    log_activity('product_save',($id?'Updated ':'Added ').$data['product_name'].' ('.$data['sku'].')',(int)$user['user_id']);
    flash('success','Product saved.');
} catch (Throwable $e) { flash('danger', $e instanceof RuntimeException && !$e instanceof PDOException ? $e->getMessage() : 'Unable to save the product. Check the details and try again.'); }
header('Location:index.php'); exit;
