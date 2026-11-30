-- SQLite schema from the WordPress 4.x migration fixture, with synthetic site data.
CREATE TABLE wp_users (
  ID  integer   NOT NULL  PRIMARY KEY AUTOINCREMENT ,
  user_login   text NOT NULL default '',
  user_pass   text NOT NULL default '',
  user_nicename   text NOT NULL default '',
  user_email   text NOT NULL default '',
  user_url   text NOT NULL default '',
  user_registered   text NOT NULL default '0000-00-00 00:00:00',
  user_activation_key   text NOT NULL default '',
  user_status   integer NOT NULL default '0',
  display_name   text NOT NULL default ''
);
CREATE TABLE wp_usermeta (
  umeta_id  integer   NOT NULL  PRIMARY KEY AUTOINCREMENT ,
  user_id  integer   NOT NULL default '0',
  meta_key   text default NULL,
  meta_value  text
);
CREATE TABLE wp_termmeta (
  meta_id  integer   NOT NULL  PRIMARY KEY AUTOINCREMENT ,
  term_id  integer   NOT NULL default '0',
  meta_key   text default NULL,
  meta_value  text
);
CREATE TABLE wp_terms (
 term_id  integer   NOT NULL  PRIMARY KEY AUTOINCREMENT ,
 name   text NOT NULL default '',
 slug   text NOT NULL default '',
 term_group  integer NOT NULL default 0
);
CREATE TABLE wp_term_taxonomy (
 term_taxonomy_id  integer   NOT NULL  PRIMARY KEY AUTOINCREMENT ,
 term_id  integer   NOT NULL default 0,
 taxonomy   text NOT NULL default '',
 description  text NOT NULL,
 parent  integer   NOT NULL default 0,
 count  integer NOT NULL default 0);
CREATE TABLE wp_term_relationships (
 object_id  integer   NOT NULL default 0,
 term_taxonomy_id  integer   NOT NULL default 0,
 term_order   integer NOT NULL default 0
);
CREATE TABLE wp_commentmeta (
  meta_id  integer   NOT NULL  PRIMARY KEY AUTOINCREMENT ,
  comment_id  integer   NOT NULL default '0',
  meta_key   text default NULL,
  meta_value  text
);
CREATE TABLE wp_comments (
  comment_ID  integer   NOT NULL  PRIMARY KEY AUTOINCREMENT ,
  comment_post_ID  integer   NOT NULL default '0',
  comment_author   text NOT NULL,
  comment_author_email   text NOT NULL default '',
  comment_author_url   text NOT NULL default '',
  comment_author_IP   text NOT NULL default '',
  comment_date   text NOT NULL default '0000-00-00 00:00:00',
  comment_date_gmt   text NOT NULL default '0000-00-00 00:00:00',
  comment_content  text NOT NULL,
  comment_karma   integer NOT NULL default '0',
  comment_approved   text NOT NULL default '1',
  comment_agent   text NOT NULL default '',
  comment_type   text NOT NULL default '',
  comment_parent  integer   NOT NULL default '0',
  user_id  integer   NOT NULL default '0'
);
CREATE TABLE wp_links (
  link_id  integer   NOT NULL  PRIMARY KEY AUTOINCREMENT ,
  link_url   text NOT NULL default '',
  link_name   text NOT NULL default '',
  link_image   text NOT NULL default '',
  link_target   text NOT NULL default '',
  link_description   text NOT NULL default '',
  link_visible   text NOT NULL default 'Y',
  link_owner  integer   NOT NULL default '1',
  link_rating   integer NOT NULL default '0',
  link_updated   text NOT NULL default '0000-00-00 00:00:00',
  link_rel   text NOT NULL default '',
  link_notes  text NOT NULL,
  link_rss   text NOT NULL default ''
);
CREATE TABLE wp_options (
  option_id  integer   NOT NULL  PRIMARY KEY AUTOINCREMENT ,
  option_name   text NOT NULL default '',
  option_value  text NOT NULL,
  autoload   text NOT NULL default 'yes');
CREATE TABLE wp_postmeta (
  meta_id  integer   NOT NULL  PRIMARY KEY AUTOINCREMENT ,
  post_id  integer   NOT NULL default '0',
  meta_key   text default NULL,
  meta_value  text
);
CREATE TABLE wp_posts (
  ID  integer   NOT NULL  PRIMARY KEY AUTOINCREMENT ,
  post_author  integer   NOT NULL default '0',
  post_date   text NOT NULL default '0000-00-00 00:00:00',
  post_date_gmt   text NOT NULL default '0000-00-00 00:00:00',
  post_content  text NOT NULL,
  post_title  text NOT NULL,
  post_excerpt  text NOT NULL,
  post_status   text NOT NULL default 'publish',
  comment_status   text NOT NULL default 'open',
  ping_status   text NOT NULL default 'open',
  post_password   text NOT NULL default '',
  post_name   text NOT NULL default '',
  to_ping  text NOT NULL,
  pinged  text NOT NULL,
  post_modified   text NOT NULL default '0000-00-00 00:00:00',
  post_modified_gmt   text NOT NULL default '0000-00-00 00:00:00',
  post_content_filtered  text NOT NULL,
  post_parent  integer   NOT NULL default '0',
  guid   text NOT NULL default '',
  menu_order   integer NOT NULL default '0',
  post_type   text NOT NULL default 'post',
  post_mime_type   text NOT NULL default '',
  comment_count  integer NOT NULL default '0'
);
CREATE INDEX user_login_key ON wp_users(user_login);
CREATE INDEX user_nicename ON wp_users(user_nicename);
CREATE INDEX user_email ON wp_users(user_email);
CREATE INDEX user_id ON wp_usermeta(user_id);
CREATE INDEX meta_key ON wp_usermeta(meta_key);
CREATE INDEX term_id ON wp_termmeta(term_id);
CREATE INDEX meta_key_44 ON wp_termmeta(meta_key);
CREATE INDEX slug ON wp_terms(slug);
CREATE INDEX name ON wp_terms(name);
CREATE UNIQUE INDEX term_id_taxonomy ON wp_term_taxonomy(term_id,taxonomy);
CREATE INDEX taxonomy ON wp_term_taxonomy(taxonomy);
CREATE INDEX term_taxonomy_id ON wp_term_relationships(term_taxonomy_id);
CREATE INDEX comment_id ON wp_commentmeta(comment_id);
CREATE INDEX meta_key_10 ON wp_commentmeta(meta_key);
CREATE INDEX comment_post_ID ON wp_comments(comment_post_ID);
CREATE INDEX comment_approved_date_gmt ON wp_comments(comment_approved,comment_date_gmt);
CREATE INDEX comment_date_gmt ON wp_comments(comment_date_gmt);
CREATE INDEX comment_parent ON wp_comments(comment_parent);
CREATE INDEX comment_author_email ON wp_comments(comment_author_email);
CREATE INDEX link_visible ON wp_links(link_visible);
CREATE UNIQUE INDEX option_name ON wp_options(option_name);
CREATE INDEX post_id ON wp_postmeta(post_id);
CREATE INDEX meta_key_3 ON wp_postmeta(meta_key);
CREATE INDEX post_name ON wp_posts(post_name);
CREATE INDEX type_status_date ON wp_posts(post_type,post_status,post_date,ID);
CREATE INDEX post_parent ON wp_posts(post_parent);
CREATE INDEX post_author ON wp_posts(post_author);
INSERT INTO wp_users (ID, user_login, user_nicename, display_name) VALUES (1, 'legacy-author', 'legacy-author', 'Legacy Author');
INSERT INTO wp_posts
  (ID, post_author, post_date, post_date_gmt, post_modified, post_modified_gmt,
   post_content, post_title, post_excerpt, post_name, to_ping, pinged, post_content_filtered)
VALUES
  (1, 1, '2018-09-10 12:00:00', '2018-09-10 12:00:00', '2018-09-10 12:00:00', '2018-09-10 12:00:00',
   'A post from the old grain.', 'Legacy post', '', 'legacy-post', '', '', '');
INSERT INTO wp_options (option_name, option_value) VALUES
  ('db_version', '38590'), ('siteurl', 'https://legacy.example.test'), ('home', 'https://legacy.example.test'),
  ('template', 'twentyseventeen'), ('stylesheet', 'twentyseventeen'),
  ('blogname', 'Legacy test site'), ('blog_charset', 'UTF-8'), ('permalink_structure', '');
INSERT INTO wp_options (option_name, option_value) VALUES ('date_format', 'F j, Y');
INSERT INTO wp_options (option_name, option_value) VALUES ('default_category', '1');
INSERT INTO wp_options (option_name, option_value) VALUES ('default_role', 'subscriber');
INSERT INTO wp_options (option_name, option_value) VALUES ('large_size_h', '1024');
INSERT INTO wp_options (option_name, option_value) VALUES ('large_size_w', '1024');
INSERT INTO wp_options (option_name, option_value) VALUES ('medium_size_h', '300');
INSERT INTO wp_options (option_name, option_value) VALUES ('medium_size_w', '300');
INSERT INTO wp_options (option_name, option_value) VALUES ('posts_per_page', '10');
INSERT INTO wp_options (option_name, option_value) VALUES ('posts_per_rss', '10');
INSERT INTO wp_options (option_name, option_value) VALUES ('rss_use_excerpt', '0');
INSERT INTO wp_options (option_name, option_value) VALUES ('thumbnail_size_h', '150');
INSERT INTO wp_options (option_name, option_value) VALUES ('thumbnail_size_w', '150');
INSERT INTO wp_options (option_name, option_value) VALUES ('time_format', 'g:i a');
INSERT INTO wp_options (option_name, option_value) VALUES ('wp_user_roles', 'a:5:{s:13:"administrator";a:2:{s:4:"name";s:13:"Administrator";s:12:"capabilities";a:61:{s:13:"switch_themes";b:1;s:11:"edit_themes";b:1;s:16:"activate_plugins";b:1;s:12:"edit_plugins";b:1;s:10:"edit_users";b:1;s:10:"edit_files";b:1;s:14:"manage_options";b:1;s:17:"moderate_comments";b:1;s:17:"manage_categories";b:1;s:12:"manage_links";b:1;s:12:"upload_files";b:1;s:6:"import";b:1;s:15:"unfiltered_html";b:1;s:10:"edit_posts";b:1;s:17:"edit_others_posts";b:1;s:20:"edit_published_posts";b:1;s:13:"publish_posts";b:1;s:10:"edit_pages";b:1;s:4:"read";b:1;s:8:"level_10";b:1;s:7:"level_9";b:1;s:7:"level_8";b:1;s:7:"level_7";b:1;s:7:"level_6";b:1;s:7:"level_5";b:1;s:7:"level_4";b:1;s:7:"level_3";b:1;s:7:"level_2";b:1;s:7:"level_1";b:1;s:7:"level_0";b:1;s:17:"edit_others_pages";b:1;s:20:"edit_published_pages";b:1;s:13:"publish_pages";b:1;s:12:"delete_pages";b:1;s:19:"delete_others_pages";b:1;s:22:"delete_published_pages";b:1;s:12:"delete_posts";b:1;s:19:"delete_others_posts";b:1;s:22:"delete_published_posts";b:1;s:20:"delete_private_posts";b:1;s:18:"edit_private_posts";b:1;s:18:"read_private_posts";b:1;s:20:"delete_private_pages";b:1;s:18:"edit_private_pages";b:1;s:18:"read_private_pages";b:1;s:12:"delete_users";b:1;s:12:"create_users";b:1;s:17:"unfiltered_upload";b:1;s:14:"edit_dashboard";b:1;s:14:"update_plugins";b:1;s:14:"delete_plugins";b:1;s:15:"install_plugins";b:1;s:13:"update_themes";b:1;s:14:"install_themes";b:1;s:11:"update_core";b:1;s:10:"list_users";b:1;s:12:"remove_users";b:1;s:13:"promote_users";b:1;s:18:"edit_theme_options";b:1;s:13:"delete_themes";b:1;s:6:"export";b:1;}}s:6:"editor";a:2:{s:4:"name";s:6:"Editor";s:12:"capabilities";a:34:{s:17:"moderate_comments";b:1;s:17:"manage_categories";b:1;s:12:"manage_links";b:1;s:12:"upload_files";b:1;s:15:"unfiltered_html";b:1;s:10:"edit_posts";b:1;s:17:"edit_others_posts";b:1;s:20:"edit_published_posts";b:1;s:13:"publish_posts";b:1;s:10:"edit_pages";b:1;s:4:"read";b:1;s:7:"level_7";b:1;s:7:"level_6";b:1;s:7:"level_5";b:1;s:7:"level_4";b:1;s:7:"level_3";b:1;s:7:"level_2";b:1;s:7:"level_1";b:1;s:7:"level_0";b:1;s:17:"edit_others_pages";b:1;s:20:"edit_published_pages";b:1;s:13:"publish_pages";b:1;s:12:"delete_pages";b:1;s:19:"delete_others_pages";b:1;s:22:"delete_published_pages";b:1;s:12:"delete_posts";b:1;s:19:"delete_others_posts";b:1;s:22:"delete_published_posts";b:1;s:20:"delete_private_posts";b:1;s:18:"edit_private_posts";b:1;s:18:"read_private_posts";b:1;s:20:"delete_private_pages";b:1;s:18:"edit_private_pages";b:1;s:18:"read_private_pages";b:1;}}s:6:"author";a:2:{s:4:"name";s:6:"Author";s:12:"capabilities";a:10:{s:12:"upload_files";b:1;s:10:"edit_posts";b:1;s:20:"edit_published_posts";b:1;s:13:"publish_posts";b:1;s:4:"read";b:1;s:7:"level_2";b:1;s:7:"level_1";b:1;s:7:"level_0";b:1;s:12:"delete_posts";b:1;s:22:"delete_published_posts";b:1;}}s:11:"contributor";a:2:{s:4:"name";s:11:"Contributor";s:12:"capabilities";a:5:{s:10:"edit_posts";b:1;s:4:"read";b:1;s:7:"level_1";b:1;s:7:"level_0";b:1;s:12:"delete_posts";b:1;}}s:10:"subscriber";a:2:{s:4:"name";s:10:"Subscriber";s:12:"capabilities";a:2:{s:4:"read";b:1;s:7:"level_0";b:1;}}}');
