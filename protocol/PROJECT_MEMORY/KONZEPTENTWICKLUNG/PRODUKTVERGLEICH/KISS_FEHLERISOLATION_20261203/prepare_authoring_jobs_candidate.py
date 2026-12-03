def prepare_authoring_jobs(batch, *, root=None, research_documents_by_slot=None,
                           verified_current_route=None):
    """Use the ORIGINAL shared research result at this EXISTING author handoff.

    One WordPress decision and one source owner. A factual-source excerpt
    receipt permits preparation of the original writer's editorial task; it
    DOES NOT approve the underlying facts, activate the production writer,
    bypass final QA or authorize a WordPress import.
    """
    if research_documents_by_slot is None:
        return prepare_shared_research(batch)
    receipt = research_documents_by_slot
    if not isinstance(receipt, dict) or receipt.get("contract") != (
            "KMULTI_HAB_ORIGINAL_SHARED_SOURCE_RECEIPT_V1"):
        return bind_existing_research(batch, research_documents_by_slot)
    route_items = (verified_current_route.get("items")
                   if isinstance(verified_current_route, dict) else None)
    product_route = isinstance(route_items, list) and any(
        isinstance(item, dict) and item.get("article_type_id") == "HAB_PRODUKTVERGLEICH"
        for item in route_items)
    expected_status = ("ORIGINAL_RESEARCH_AND_APPROVED_PRODUCT_PACKAGES_BOUND_NOT_RELEASED"
                       if product_route else
                       "ALL_ORIGINAL_SOURCE_EXCERPTS_MATCHED_SEMANTIC_APPROVAL_AND_WRITER_BLOCKED")
    if (not isinstance(batch, dict)
            or receipt.get("status") != expected_status
            or receipt.get("source_batch_sha256") != batch.get("batch_sha256")
            or receipt.get("item_count") != batch.get("item_count")
            or receipt.get("portal_id") != "hab_und_bewahr"
            or receipt.get("semantic_fact_approval") is not False
            or receipt.get("research_complete") is not False
            or receipt.get("writer_allowed") is not False
            or receipt.get("publish_allowed") is not False
            or verified_current_route is None):
        raise AuthoringBlocked("KMULTI_REAL_SOURCE_OR_ORIGINAL_ROUTE_MISSING")
    # The already existing Hab bridge reuses the one WordPress portal/type
    # decision. No new type selection and no Referenzsystem import.
    from hab_five_field_bridge import bind_hab_batch
    original_digest = digest(batch)
    # Pass held positions from the already bound original research receipt.
    # The author below checks their transport identity before omitting any job.
    rows_for_routing=receipt.get("items")
    held_positions=tuple(i for i,row in enumerate(rows_for_routing)
                         if isinstance(row,dict) and row.get("source_status")=="PV_HELD_BY_ORIGINAL_SOURCE_OWNER") if isinstance(rows_for_routing,list) else ()
    bound = bind_hab_batch(batch, root=root, include_rulebooks=True,
                           verified_current_route=verified_current_route,
                           held_positions=held_positions)
    actual_rows, original_rows, bindings = (receipt.get("items"),
        batch.get("items"), bound.get("bindings"))
    if (not isinstance(actual_rows, list) or not isinstance(original_rows, list)
            or not isinstance(bindings, list)
            or len(actual_rows) != len(original_rows) or
            len(bindings) != len(original_rows) or
            not original_rows or digest(batch) != original_digest):
        raise AuthoringBlocked("KMULTI_SHARED_RESEARCH_AUTHOR_IDENTITY_DRIFT")
    ids = verified_current_route.get("items")
    if not isinstance(ids, list) or len(ids) != len(original_rows):
        raise AuthoringBlocked("KMULTI_ORIGINAL_AUTHOR_ARTICLE_ID_MISSING")
    jobs = []
    held = []
    for position, (row, facts, book, linked) in enumerate(
            zip(original_rows, actual_rows, bindings, ids)):
        if book.get("rulebook_id") == "HAB_PRODUKTVERGLEICH":
            if isinstance(facts,dict) and facts.get("source_status") == "PV_HELD_BY_ORIGINAL_SOURCE_OWNER":
                if (facts.get("article_id") != linked.get("article_id")
                        or facts.get("original_five_fields") != row
                        or facts.get("portal_rulebook_id_after_research") != book["rulebook_id"]
                        or facts.get("product_package_ref") != linked.get("product_package_ref")
                        or facts.get("source_owner_product_release_verified") is not False
                        or facts.get("writer_allowed") is not False
                        or "product_package" in facts or "fact_rows" in facts
                        or not isinstance(facts.get("source_hold_reason"),str)
                        or not facts["source_hold_reason"]):
                    raise AuthoringBlocked("KMULTI_AUTHOR_HELD_IDENTITY_INVALID:"+str(position))
                held.append({"position":position,"article_id":facts["article_id"],
                             "original_five_fields":dict(row),
                             "product_package_ref":facts["product_package_ref"],
                             "source_hold_reason":facts["source_hold_reason"]})
                continue
            # The existing source owner must have verified the genuine release.
            # This author only binds the already approved result to its own job.
            packet = facts.get("product_package") if isinstance(facts, dict) else None
            editorial = packet.get("original_editorial_preparation") if isinstance(packet, dict) else None
            if (not isinstance(packet, dict)
                    or facts.get("article_id") != linked.get("article_id")
                    or facts.get("original_five_fields") != row
                    or facts.get("portal_rulebook_id_after_research") != book["rulebook_id"]
                    or facts.get("source_owner_product_release_verified") is not True
                    or packet.get("article_id") != linked.get("article_id")
                    or packet.get("original_five_fields") != row
                    or packet.get("product_package_ref") != linked.get("product_package_ref")
                    or not isinstance(editorial, dict)
                    or editorial.get("handoff_allowed") is not True
                    or packet.get("publish_allowed") is not False):
                raise AuthoringBlocked("KMULTI_AUTHOR_PRODUCT_RELEASE_OR_IDENTITY_INVALID:"+str(position))
            jobs.append({
                "contract":"KMULTI_HAB_AUTHORING_JOB_V1",
                "status":"EXISTING_AUTHOR_DRAFT_TASK_APPROVED_PRODUCT_PACKAGE_QA_PENDING",
                "position":position, "article_id":facts["article_id"],
                "original_five_fields":dict(row),
                "portal_id":"hab_und_bewahr",
                "rulebook_id":book["rulebook_id"],
                "rulebook":book["rulebook"],
                "product_package":packet,
                "type_metadata":{"comparison_targets":[m["name"] for m in packet["products"]],
                                 "comparison_criteria":list(packet["criteria"])},
                "source_batch_sha256":batch["batch_sha256"],
                "source_owner_product_release_verified":True,
                "new_research_performed":False,
                "draft_task_prepared":True,
                "writer_can_run":False,
                "publish_allowed":False
            })
            continue
        evidence = facts.get("fact_rows") if isinstance(facts, dict) else None
        if (not isinstance(facts, dict) or facts.get("article_id") != linked.get("article_id")
                or facts.get("original_five_fields") != row
                or facts.get("portal_rulebook_id_after_research") != book.get("rulebook_id")
                or not isinstance(evidence, list) or len(evidence) < 3
                or any(not isinstance(fact,dict)
                        or fact.get("source_retrieval_confirmed") is not True
                        or not fact.get("retrieved_original_sha256")
                        or not fact.get("source_url") or not fact.get("statement")
                        for fact in evidence)):
            raise AuthoringBlocked("KMULTI_AUTHOR_FACT_SOURCE_OR_IDENTITY_INVALID:"+str(position))
        jobs.append({
            "contract":"KMULTI_HAB_AUTHORING_JOB_V1",
            "status":"EXISTING_AUTHOR_DRAFT_TASK_SOURCE_CAPTURED_QA_PENDING",
            "position":position, "article_id":facts["article_id"],
            "original_five_fields":dict(row),
            "portal_id":"hab_und_bewahr",
            "rulebook_id":book["rulebook_id"],
            "rulebook":book["rulebook"],
            "source_fact_rows":evidence,
            "source_batch_sha256":batch["batch_sha256"],
            "source_retrieval_confirmed":True,
            "fact_owner_semantic_approval":False,
            "draft_task_prepared":True,
            "writer_can_run":False,
            "publish_allowed":False
        })
    result = {
        "contract":"KMULTI_HAB_AUTHORING_BATCH_V1",
        "status":("EXISTING_AUTHOR_TASKS_ATTACHED_TO_APPROVED_PRODUCT_PACKAGES_NOT_RELEASED"
                  if product_route else "EXISTING_AUTHOR_TASKS_ATTACHED_TO_REAL_RESEARCH_NOT_RELEASED"),
        "portal_id":"hab_und_bewahr",
        "source_batch_sha256":batch["batch_sha256"],
        "item_count":len(jobs),
        "jobs":jobs,
        "new_research_performed":False,
        "article_type_decided_again":False,
        "writer_can_run":False,
        "author_draft_tasks_prepared":bool(jobs),
        "full_qa_approved":False,
        "publish_allowed":False
    }
    if held:
        result["held_items"]=held
        result["original_item_count"]=len(original_rows)
    return result
