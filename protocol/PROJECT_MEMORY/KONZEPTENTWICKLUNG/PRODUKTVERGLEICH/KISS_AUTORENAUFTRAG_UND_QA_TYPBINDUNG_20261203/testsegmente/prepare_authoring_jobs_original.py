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
    if (not isinstance(batch, dict)
            or receipt.get("status") !=
                "ALL_ORIGINAL_SOURCE_EXCERPTS_MATCHED_SEMANTIC_APPROVAL_AND_WRITER_BLOCKED"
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
    bound = bind_hab_batch(batch, root=root, include_rulebooks=True,
                           verified_current_route=verified_current_route)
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
    for position, (row, facts, book, linked) in enumerate(
            zip(original_rows, actual_rows, bindings, ids)):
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
    return {
        "contract":"KMULTI_HAB_AUTHORING_BATCH_V1",
        "status":"EXISTING_AUTHOR_TASKS_ATTACHED_TO_REAL_RESEARCH_NOT_RELEASED",
        "portal_id":"hab_und_bewahr",
        "source_batch_sha256":batch["batch_sha256"],
        "item_count":len(jobs),
        "jobs":jobs,
        "new_research_performed":False,
        "article_type_decided_again":False,
        "writer_can_run":False,
        "author_draft_tasks_prepared":True,
        "full_qa_approved":False,
        "publish_allowed":False
    }
