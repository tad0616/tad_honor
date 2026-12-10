<{if ($show_error|default:'0') == '1'}>
  <div class="alert alert-warning"><{$msg|default:''|escape}></div>
<{else}>
<form action="import.php" method="post" class="tad-honor-import">
  <div class="table-responsive">
  <table class="table table-striped table-hover align-middle">
    <thead>
      <tr>
        <th scope="col">honor_person</th>
        <th scope="col"><{$smarty.const._MA_TADHONOR_HONOR_TITLE}></th>
        <th scope="col"><{$smarty.const._MA_TADHONOR_HONOR_CONTENT}></th>
        <th scope="col"><{$smarty.const._MA_TADHONOR_HONOR_UNIT}></th>
        <th scope="col"><{$smarty.const._MA_TADHONOR_HONOR_DATE}></th>
        <th scope="col"><{$smarty.const._MA_TADHONOR_HONOR_COUNTER}></th>
        <th scope="col"><{$smarty.const._TAD_FUNCTION}></th>
      </tr>
    </thead>
    <tbody>
      <{foreach from=$all_content item=data}>
        <tr>
          <td><{$data.honor_person|escape}></td>
          <td><{$data.honor_title|escape}></td>
          <td class="tad-honor-import-content"><{$data.honor_content|strip_tags|truncate:120|escape}></td>
          <td><{$data.write_department|escape}></td>
          <td class="text-nowrap"><{$data.write_date|escape}></td>
          <td><{$data.click|escape}></td>
          <td>
            <input type="checkbox" name="honor_sn[]" value="<{$data.honor_sn}>" checked aria-label="<{$data.honor_title|escape}>">
          </td>
        </tr>
      <{/foreach}>
    </tbody>
  </table>
  </div>
  <div class="text-center">
    <{$token_form|default:''}>
    <input type="hidden" name="op" value="import_now">
    <button type="submit" class="btn btn-lg btn-primary"><i class="fa fa-cloud-download" aria-hidden="true"></i> <{$smarty.const._MA_TADHONOR_IMPORT}></button>
  </div>
</form>
<{/if}>
