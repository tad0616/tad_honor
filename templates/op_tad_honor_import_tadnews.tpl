<{if ($show_error|default:'0') == '1'}>
  <div class="alert alert-warning"><{$msg|default:''|escape}></div>
<{elseif $all_cate|default:false}>
<form action="import_tadnews.php" method="post" class="tad-honor-import">
    <div class="input-group">
        <label class="input-group-text" for="ncsn"><{$smarty.const._MA_TADHONOR_SELECT_HONOR_CATE}></label>
        <select name="ncsn" id="ncsn" class="form-control form-select">
            <{foreach from=$all_cate item=data}>
                <option value="<{$data.ncsn}>"><{$data.nc_title|escape}></option>
            <{/foreach}>
        </select>
        <input type="hidden" name="op" value="list_tadnews">
        <button type="submit" class="btn btn-primary"><i class="fa fa-cloud-download" aria-hidden="true"></i> <{$smarty.const._MA_TADHONOR_IMPORT}></button>
    </div>
</form>
<{/if}>
