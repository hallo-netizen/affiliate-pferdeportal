"""K-Multi existing shared-research owner: one source fetch per official URL.

This is an extension of the actual shared owner (kmulti_primary_source_capture),
NOT a new fact authority and NOT an article writer. It binds current frozen
WordPress articles to exact externally found source excerpts. Semantic approval,
article writing, full QA and publication remain locked. No legacy Referenzsystem calls.
"""
from __future__ import annotations
import argparse
import base64
import os
import urllib.request
import urllib.error
from collections import defaultdict
from copy import deepcopy
import hashlib
import json
from pathlib import Path

from kmulti_portal_entry import load_registry,verify_source,build_worker_handoff
from kmulti_primary_source_capture import verify_excerpts_once,CaptureBlocked

CONTRACT='KMULTI_HAB_REAL_SOURCE_EVIDENCE_REQUEST_V1'

class ResearchBlocked(ValueError):
    pass


def check(condition,reason):
    if not condition:raise ResearchBlocked(reason)


def _sha(obj):
    return hashlib.sha256(json.dumps(obj,sort_keys=True,ensure_ascii=False,
        separators=(',',':')).encode('utf-8')).hexdigest()


def bind_product_workspace(worker:dict, report:dict) -> dict:
    """Resolve an existing product owner's packet, without fact or selection decisions.

    This is transport inside the original source owner. The workspace export is
    the existing product data format, not a second store. A preview is NOT an
    authenticated release. This function never claims source capture or approval.
    """
    ref=worker.get('product_package_ref')
    check(worker.get('portal_id')=='hab_und_bewahr' and
          worker.get('portal_rulebook_id_after_research')=='HAB_PRODUKTVERGLEICH' and
          isinstance(ref,dict),'PV_ORIGINAL_REFERENCE_REQUIRED')
    check(isinstance(report,dict) and report.get('contract')=='PV_WORKSPACE_EXPORT_V1' and
          report.get('context',{}).get('portal')==worker['portal_id'] and
          report.get('publish_allowed') is False,'PV_ORIGINAL_WORKSPACE_REQUIRED')
    gid=ref['group_id']
    delivery=report.get('editorial_preparation',{}).get(gid)
    check(isinstance(delivery,dict),'PV_PACKAGE_NOT_FOUND')
    raw=delivery.get('packet_json')
    check(isinstance(raw,str) and len(raw.encode('utf-8'))<=131072,'PV_PACKET_MISSING_OR_TOO_LARGE')
    # The sole transport check: exact bytes against the already bound WP reference.
    check(hashlib.sha256(raw.encode('utf-8')).hexdigest()==ref.get('package_digest'),
          'PV_PACKAGE_CONTENT_CHANGED')
    packet=json.loads(raw)
    check(isinstance(packet,dict) and packet.get('portal')==worker['portal_id'] and
          packet.get('group_id')==gid,'PV_PACKET_WRONG_OWNER_OR_GROUP')
    editorial=packet['editorial']
    # Consume only these bound bytes, not any other (editable) export section.
    return {'article_id':worker['article_id'],'original_five_fields':worker['original_five_fields'],
            'product_package_ref':ref,'group':editorial['group'],'checked_on':packet['checked_on'],
            'scope':packet['scope'],'products':packet['products'],
            'criteria':packet['criteria'],'recommendations':packet['recommendations'],
            'affiliate_preview':packet['affiliate_preview'],
            'original_editorial_preparation':editorial,
            'source_retrieval_performed':False,'writer_allowed':False,'publish_allowed':False}


def fetch_product_workspace(worker:dict) -> dict:
    """Native authenticated read of one released packet, never a downloaded report.

    Fixed portal origin, TLS verification, no redirects and bounded response.
    Credentials are not stored in files, supplied by orders, or logged.
    """
    ref=worker.get('product_package_ref') or {}
    gid=ref.get('group_id','')
    check(worker.get('portal_id')=='hab_und_bewahr' and
          isinstance(gid,str) and len(gid)==26 and gid.startswith('g_') and
          all(c in '0123456789abcdef' for c in gid[2:]),'PV_ORIGINAL_REFERENCE_REQUIRED')
    user=os.environ.get('KMULTI_HAB_PV_WP_USER','')
    password=os.environ.get('KMULTI_HAB_PV_WP_APP_PASSWORD','')
    check(bool(user and password) and ':' not in user,'PV_NATIVE_READ_ACCESS_NOT_CONFIGURED')
    class NoRedirect(urllib.request.HTTPRedirectHandler):
        def redirect_request(self,req,fp,code,msg,headers,newurl):
            raise ResearchBlocked('PV_NATIVE_READ_REDIRECT_BLOCKED')
    url='https://hab-und-bewahr.de/wp-json/produktvergleich/v1/fachpaket/'+gid
    token=base64.b64encode((user+':'+password).encode()).decode('ascii')
    req=urllib.request.Request(url,headers={'Authorization':'Basic '+token,'Accept':'application/json','Cache-Control':'no-cache'},method='GET')
    try:
        with urllib.request.build_opener(NoRedirect()).open(req,timeout=12) as response:
            check(response.status==200 and response.geturl()==url,'PV_NATIVE_READ_ORIGIN_INVALID')
            check(response.headers.get_content_type()=='application/json','PV_NATIVE_READ_CONTENT_TYPE_INVALID')
            data=response.read(262145)
            check(len(data)<=262144,'PV_NATIVE_READ_TOO_LARGE')
            report=json.loads(data)
    except urllib.error.HTTPError as exc:
        raise ResearchBlocked('PV_NATIVE_READ_HTTP_'+str(exc.code)) from None
    except (OSError,ValueError) as exc:
        if isinstance(exc,ResearchBlocked):raise
        raise ResearchBlocked('PV_NATIVE_READ_UNAVAILABLE') from None
    return report


def run(package:dict, request:dict, *, registry_path:Path,
        retrieve_original=None, product_workspace=None) -> dict:
    """Execute actual original owner. `retrieve_original` only for offline tests.

    No trust in unsigned request metadata, article type or source quality.
    Only the exact external WordPress receipt binds article identity.
    """
    original=deepcopy(package)
    routed=verify_source(package,load_registry(registry_path))
    check(routed['portal_id']=='hab_und_bewahr','CURRENT_WORDPRESS_PORTAL_NOT_HAB')
    workers=build_worker_handoff(routed)
    check(1<=workers['item_count']<=50,'ORIGINAL_ARTICLE_COUNT_OUT_OF_BOUNDS')
    # Resolve approved product packets at the existing source owner. An uploaded
    # preview can never stand in for the authenticated native transport.
    comparisons=[w for w in workers['workers'] if w.get('portal_rulebook_id_after_research')=='HAB_PRODUKTVERGLEICH']
    product_rows={};native_reads={};native_errors={}
    if product_workspace is not None:
        for worker in comparisons:
            preview=bind_product_workspace(worker,product_workspace)
            owner=preview['original_editorial_preparation']
            check(owner.get('handoff_allowed') is True,
                  'PV_ORIGINAL_PACKAGE_NOT_RELEASED:'+','.join(owner.get('blocking_reasons',[])))
            raise ResearchBlocked('PV_RELEASE_ORIGIN_NOT_VERIFIED')
    check(isinstance(request,dict) and request.get('contract')==CONTRACT,
          'RESEARCH_REQUEST_INVALID')
    check(request.get('source_batch_sha256')==routed['source_batch_sha256'],
          'RESEARCH_BATCH_IDENTITY_DRIFT')
    check(set(request)=={'contract','source_batch_sha256','items'},'EXTRA_RESEARCH_FIELDS')
    entries=request['items']
    check(isinstance(entries,list) and len(entries)==workers['item_count'],
          'RESEARCH_ARTICLE_COUNT_DRIFT')
    check([i.get('article_id') for i in entries]==[w['article_id'] for w in workers['workers']],
          'RESEARCH_ARTICLE_ID_DRIFT')
    check([i.get('target_keyword') for i in entries]==[
        w['original_five_fields']['target_keyword'] for w in workers['workers']],
          'RESEARCH_KEYWORD_DRIFT')
    # Isolate a product-specific failure at its existing research owner. The
    # original batch and positions stay intact, and no dummy facts are created.
    for worker,entry in zip(workers['workers'],entries):
        if worker.get('portal_rulebook_id_after_research')!='HAB_PRODUKTVERGLEICH':
            continue
        ref=worker['product_package_ref'];gid=ref['group_id']
        row={'article_id':worker['article_id'],
             'original_five_fields':worker['original_five_fields'],
             'portal_rulebook_id_after_research':worker['portal_rulebook_id_after_research'],
             'writer_allowed':False}
        try:
            check(set(entry)=={'article_id','target_keyword'},'PV_NO_NEW_RESEARCH_FIELDS')
            if gid not in native_reads and gid not in native_errors:
                try:native_reads[gid]=fetch_product_workspace(worker)
                except ResearchBlocked as exc:native_errors[gid]=str(exc)
            if gid in native_errors:raise ResearchBlocked(native_errors[gid])
            try:bound=bind_product_workspace(worker,native_reads[gid])
            except (KeyError,TypeError,AttributeError,ValueError) as exc:
                if isinstance(exc,ResearchBlocked):raise
                raise ResearchBlocked('PV_NATIVE_PACKET_SCHEMA_INVALID') from None
            owner=bound['original_editorial_preparation']
            check(isinstance(owner,dict),'PV_NATIVE_PACKET_SCHEMA_INVALID')
            reasons=owner.get('blocking_reasons')
            check(isinstance(reasons,list) and all(isinstance(x,str) for x in reasons),
                  'PV_NATIVE_PACKET_SCHEMA_INVALID')
            check(owner.get('handoff_allowed') is True and reasons==[],
                  'PV_ORIGINAL_PACKAGE_NOT_RELEASED:'+','.join(reasons))
            row.update(product_package=bound,source_owner_product_release_verified=True)
        except ResearchBlocked as exc:
            # Keep original error behavior for a single failed job. A mixed
            # order instead retains the held item and proceeds with the others.
            if len(entries)==1:raise
            row.update(source_owner_product_release_verified=False,
                       product_package_ref=ref,source_hold_reason=str(exc),
                       source_status='PV_HELD_BY_ORIGINAL_SOURCE_OWNER')
        product_rows[worker['article_id']]=row
    # One source is evaluated exactly once for all articles. This is owned by
    # the existing shared source owner, never by a new downstream QA stage.
    grouped=defaultdict(list)
    facts_by_article=[]
    for pos,entry in enumerate(entries):
        if entry['article_id'] in product_rows:
            facts_by_article.append(product_rows[entry['article_id']]);continue
        check(set(entry)=={'article_id','target_keyword','claims'},'RESEARCH_ITEM_FIELDS_INVALID')
        claims=entry['claims']
        check(isinstance(claims,list) and 3<=len(claims)<=20,'RESEARCH_FACT_COUNT_INCOMPLETE')
        fact_ids=set(); facts=[]
        for item in claims:
            check(isinstance(item,dict) and set(item)=={
                'source_url','statement','evidence_text'},'RESEARCH_CLAIM_FIELDS_INVALID')
            url,statement,quote=item['source_url'],item['statement'],item['evidence_text']
            check(all(isinstance(x,str) and x.strip() and x.strip()==x
                for x in (url,statement,quote)),'RESEARCH_CLAIM_EMPTY')
            check(statement.casefold()!=quote.casefold(),
                  'RESEARCH_STATEMENT_MUST_NOT_REPEAT_EXCERPT')
            check(len(quote.split())<=15,'RESEARCH_QUOTE_TOO_LONG')
            fid=hashlib.sha256((entry['article_id']+'|'+url+'|'+quote).encode()).hexdigest()[:16]
            check(fid not in fact_ids,'RESEARCH_FACT_DUPLICATE')
            fact_ids.add(fid)
            grouped[url].append({'statement':statement,'evidence_text':quote})
            facts.append({'fact_id':fid,'statement':statement,'source_url':url,
                          'evidence_text':quote,'source_retrieval_confirmed':False})
        facts_by_article.append({'article_id':entry['article_id'],
            'original_five_fields':workers['workers'][pos]['original_five_fields'],
            'portal_rulebook_id_after_research':workers['workers'][pos][
                'portal_rulebook_id_after_research'],
            'fact_rows':facts,'fact_owner_semantic_approval':False,
            'writer_allowed':False})
    if len(product_rows)!=len(entries):check(len(grouped)>=2,'RESEARCH_PUBLISHERS_TOO_FEW')
    source_result={}
    for url,claims in grouped.items():
        try:
            result=verify_excerpts_once(url,'hab_und_bewahr',claims,
                                         retrieve_original=retrieve_original)
        except CaptureBlocked as exc:
            # Preserve the original rejection and identify its repair target.
            raise CaptureBlocked(str(exc)+' | source_url='+url) from exc
        check(result['status']=='EXCERPTS_MATCHED_SEMANTIC_RESEARCH_APPROVAL_OPEN' and
              result['excerpt_count']==len(claims) and
              result['research_complete'] is False,'ORIGINAL_RESEARCH_SOURCE_NOT_VERIFIED')
        source_result[url]={'source_kind':result['source_kind'],
            'retrieved_original_sha256':result['retrieved_original_sha256'],
            'matched_claim_count':result['excerpt_count']}
    check(package==original,'ORIGINAL_WORDPRESS_INPUT_CHANGED')
    for article in facts_by_article:
        for row in article.get('fact_rows',[]):
            row['source_retrieval_confirmed']=True
            row['retrieved_original_sha256']=source_result[row['source_url']][
                'retrieved_original_sha256']
    result={'contract':'KMULTI_HAB_ORIGINAL_SHARED_SOURCE_RECEIPT_V1',
        'status':('ORIGINAL_RESEARCH_AND_APPROVED_PRODUCT_PACKAGES_BOUND_NOT_RELEASED' if product_rows else 'ALL_ORIGINAL_SOURCE_EXCERPTS_MATCHED_SEMANTIC_APPROVAL_AND_WRITER_BLOCKED'),
        'portal_id':'hab_und_bewahr','source_batch_sha256':routed['source_batch_sha256'],
        'item_count':len(facts_by_article),'total_claims':sum(len(x.get('fact_rows',[])) for x in facts_by_article),
        'distinct_official_sources':len(source_result),'sources':source_result,
        'items':facts_by_article,'original_3_article_metadata_unchanged':True,
        'semantic_fact_approval':False,'research_complete':False,
        'no_provider_keyword_queries':True,
        'writer_allowed':False,'language_tool_performed':False,
        'full_qa_performed':False,'publish_allowed':False,
        'wordpress_import_created':False}
    if any('source_hold_reason' in row for row in facts_by_article):
        result['held_article_count']=sum('source_hold_reason' in row for row in facts_by_article)
        result['ready_article_count']=len(facts_by_article)-result['held_article_count']
    return result



def bind_reviewed_claim_context(original_receipt: dict, contextual_review: dict) -> dict:
    """Same K-Multi SOURCE owner: bind a partial human source-context review.

    This proves the review dossier matches all original article/claim identity
    fields. It does NOT claim that all body assertions are checked, nor replace
    full independent semantic QA. No second source lookup, no Referenzsystem, no release.
    """
    check(isinstance(original_receipt, dict) and
          original_receipt.get("contract") ==
          "KMULTI_HAB_ORIGINAL_SHARED_SOURCE_RECEIPT_V1" and
          original_receipt.get("semantic_fact_approval") is False and
          original_receipt.get("publish_allowed") is False,
          "HAB_REVIEW_ORIGINAL_SOURCE_NOT_FROZEN")
    check(isinstance(contextual_review, dict) and
          contextual_review.get("contract") ==
          "KMULTI_HAB_HUMAN_REVIEW_OF_TWELVE_RECEIPTED_CLAIMS_V1" and
          contextual_review.get("status") ==
          "PARTIAL_SOURCE_CLAIM_CONTEXT_REVIEW_NOT_FULL_FACT_APPROVAL" and
          contextual_review.get("source_batch_sha256") ==
          original_receipt.get("source_batch_sha256") and
          contextual_review.get("semantic_fact_approval") is False and
          contextual_review.get("publish_allowed") is False,
          "HAB_REVIEW_NOT_PARTIAL_OR_ORIGINAL_BATCH")
    rows = original_receipt.get("items")
    expected = {}
    for i, article in enumerate(rows or []):
        for fact in article.get("fact_rows", []):
            fid = fact["fact_id"]
            check(fid not in expected, "HAB_REVIEW_ORIGINAL_FACT_IDS_DUPLICATE")
            expected[fid] = (
                i + 1, article["article_id"], fact["statement"],
                fact["source_url"], fact["evidence_text"])
    claims = contextual_review.get("claims")
    check(len(expected) == 12 and isinstance(claims, list) and
          len(claims) == len(expected) and
          contextual_review.get("total_claims_reviewed") == len(expected) and
          contextual_review.get("claims_consistent_with_checked_official_context")
          == len(expected), "HAB_REVIEW_CLAIM_COUNT_MISMATCH")
    found = set()
    for r in claims:
        check(isinstance(r, dict) and isinstance(r.get("fact_id"), str),
              "HAB_REVIEW_CLAIM_INVALID")
        fid = r["fact_id"]
        check(fid in expected and fid not in found,
              "HAB_REVIEW_CLAIM_ID_MISSING_OR_DUPLICATE")
        found.add(fid)
        assert_fields = (
            r.get("article_index"), r.get("article_id"), r.get("statement"),
            r.get("original_exact_source_url"), r.get("original_evidence_text"))
        check(assert_fields == expected[fid],
              "HAB_REVIEW_CLAIM_SOURCE_TEXT_OR_ARTICLE_DRIFT:" + fid)
        check(r.get("review") ==
              "SUPPORTED_IN_REVIEWED_CONTEXT_WITH_SCOPE_QUALIFICATION_NOT_FULL_ARTICLE_APPROVAL" and
              isinstance(r.get("scope_comment"), str) and len(r["scope_comment"]) > 15 and
              isinstance(r.get("actual_official_context_paraphrase"), str) and
              len(r["actual_official_context_paraphrase"]) > 15 and
              r.get("current_source_byte_hash_compared_to_20261121") is False,
              "HAB_REVIEW_QUALIFICATION_MISSING:" + fid)
    source_urls = set(expected[fid][3] for fid in expected)
    check(source_urls == set(contextual_review.get("official_sources", [])) and
          contextual_review.get("examined_source_count") == len(source_urls) == 5 and
          found == set(expected), "HAB_REVIEW_SOURCE_COVERAGE_DRIFT")
    return {
        "contract": "KMULTI_HAB_ORIGINAL_SOURCE_OWNER_PARTIAL_CONTEXT_BINDING_V1",
        "status": "TWELVE_SOURCE_CLAIM_CONTEXTS_REVIEWED_FIVE_SOURCES_NO_ARTICLE_APPROVAL",
        "source_batch_sha256": original_receipt["source_batch_sha256"],
        "claims_present_in_frozen_receipt": len(expected),
        "sources_present_in_frozen_receipt": len(source_urls),
        "reviewed_claim_contexts": len(found),
        "original_source_fetch_repeated": False,
        "reviewer_context_is_independent_of_original_bytes": True,
        "full_article_semantic_approval": False,
        "all_110_hab_rules_verified": False,
        "writer_allowed": False,
        "publish_allowed": False,
    }


def main():
    p=argparse.ArgumentParser()
    p.add_argument('original_wordpress_source')
    p.add_argument('current_research_request')
    p.add_argument('--registry',required=True)
    p.add_argument('--output',required=True)
    x=p.parse_args()
    destination=Path(x.output)
    if destination.name=='KMULTI_WORDPRESS_IMPORT.json':
        raise SystemExit('RESEARCH_NOT_A_WORDPRESS_IMPORT')
    if destination.exists():destination.unlink()
    try:
        result=run(json.loads(Path(x.original_wordpress_source).read_text()),
                   json.loads(Path(x.current_research_request).read_text()),
                   registry_path=Path(x.registry))
    except (ResearchBlocked,CaptureBlocked,ValueError,OSError,KeyError,TypeError) as e:
        raise SystemExit('K_MULTI_HAB_OFFICIAL_RESEARCH_BLOCKED:'+str(e))
    destination.write_text(json.dumps(result,ensure_ascii=False,indent=2)+'\n',encoding='utf-8')
    print(json.dumps({'status':result['status'],'articles':result['item_count'],
        'original_official_urls_retrieved':result['distinct_official_sources'],
        'original_excerpts_matched':result['total_claims'],
        'research_complete':False,'writer_allowed':False,
        'output':str(destination)},ensure_ascii=False))

if __name__=='__main__':main()
