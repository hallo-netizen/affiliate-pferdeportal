<?php
// Isolated test database only: keep default content and exclude it from the test.
$term=wp_insert_term('Airbrush Test','category',['slug'=>'airbrush-test']);
$ids=[];
foreach(['Airbrush als Hobby für Einsteiger','Airbrushpistolen für Modellbau und Malerei auswählen','Airbrush Tattoos mit Schablonen selbst gestalten'] as $i=>$title){
  $id=wp_insert_post(['post_type'=>'post','post_status'=>'publish','post_title'=>$title,'post_category'=>[(int)$term['term_id']],'post_content'=>'<p>Einführung zum Hobby Airbrush.</p><h2>Weiterführende Informationen</h2><p>Weitere Informationen und <a href="https://example.org/editorial">EditorialLinkFixture</a>.</p><h2>Material</h2><p>Modellbau und Malerei.</p><!--nextpage--><p>Weitere Seite.</p>','post_date'=>'2025-01-0'.($i+1).' 12:00:00'],true);
  if(is_wp_error($id))throw new RuntimeException($id->get_error_message());
  wp_set_post_tags($id,'Airbrush');
  $ids[]=(int)$id;
}
// Restrict previous/next results to the three deliberately seeded test posts
// by treating the fresh WP install's default example post as draft.
foreach(get_posts(['post_type'=>'post','post_status'=>'publish','numberposts'=>-1,'post__not_in'=>$ids]) as $p) {
  if($p->post_title==='Hello world!')wp_update_post(['ID'=>$p->ID,'post_status'=>'draft']);
}
file_put_contents('/tmp/hd-nav-ids.json',json_encode($ids));
